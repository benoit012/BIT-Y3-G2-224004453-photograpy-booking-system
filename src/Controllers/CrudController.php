<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\CatalogModel;
use App\Models\UserModel;
use App\Services\EntityCatalog;
use App\Services\Validator;
use PDOException;

final class CrudController
{
    private ?CatalogModel $catalog = null;
    private ?UserModel $users = null;
    private array $definition;

    public function __construct(private string $entity)
    {
        $this->definition = EntityCatalog::get($entity);
        if ($entity === 'users') {
            $this->users = new UserModel(db());
        } else {
            $this->catalog = new CatalogModel(db(), $entity);
        }
    }

    public function index(): void
    {
        $user = $this->authorize();
        $ownerId = in_array($this->entity, ['bookings', 'galleries'], true) && $user['role'] !== 'admin'
            ? (int) $user['user_id']
            : null;
        $rows = $this->entity === 'users'
            ? $this->users->all()
            : $this->catalog->all($ownerId);
        render('entity/list', [
            'title' => $this->definition['title'],
            'entity' => $this->entity,
            'definition' => $this->definition,
            'rows' => $rows,
            'user' => $user,
        ]);
    }

    public function create(): void
    {
        $this->authorizeMutation();
        $this->showForm(null, []);
    }

    public function edit(): void
    {
        $user = $this->authorizeMutation();
        $id = $this->recordId();
        $record = $this->entity === 'users' ? $this->users->find($id) : $this->catalog->find($id);
        if (!$record) {
            http_response_code(404);
            render('error', ['title' => 'Not found', 'message' => 'That record does not exist.']);
            return;
        }
        $this->assertBookingAccess($record, $user);
        $this->assertGalleryAccess($record, $user);
        $this->showForm($record, $record);
    }

    public function store(): void
    {
        $this->authorizeMutation();
        $this->persist(null);
    }

    public function update(): void
    {
        $user = $this->authorizeMutation();
        $id = $this->recordId();
        $record = $this->entity === 'users' ? $this->users->find($id) : $this->catalog->find($id);
        if (!$record) {
            http_response_code(404);
            render('error', ['title' => 'Not found', 'message' => 'That record does not exist.']);
            return;
        }
        $this->assertBookingAccess($record, $user);
        $this->assertGalleryAccess($record, $user);
        $this->persist($id, $record);
    }

    public function delete(): void
    {
        $current = $this->authorizeMutation();
        $id = $this->recordId();

        if ($this->entity === 'users') {
            $user = $this->users->find($id);
            if (!$user) {
                flash('error', 'That user no longer exists.');
                redirect('?route=users');
            }
            if ($id === (int) $current['user_id']) {
                flash('error', 'You cannot delete the account you are currently using.');
                redirect('?route=users');
            }
            if ($user['role'] === 'admin' && $this->users->adminCount() <= 1) {
                flash('error', 'The last administrator account cannot be deleted.');
                redirect('?route=users');
            }
            $deleted = $this->users->delete($id);
        } else {
            if ($this->entity === 'bookings') {
                $booking = $this->catalog->find($id);
                if (!$booking) {
                    flash('error', 'That record no longer exists.');
                    redirect('?route=bookings');
                }
                $this->assertBookingAccess($booking, $current);
            } elseif ($this->entity === 'galleries') {
                $gallery = $this->catalog->find($id);
                if (!$gallery) {
                    flash('error', 'That record no longer exists.');
                    redirect('?route=galleries');
                }
                $this->assertGalleryAccess($gallery, $current);
            }
            try {
                $deleted = $this->catalog->delete($id);
            } catch (PDOException $exception) {
                error_log('Photography booking delete blocked by a database constraint: ' . $exception->getMessage());
                flash('error', 'This record is still referenced by related records and cannot be deleted.');
                redirect('?route=' . $this->entity);
            }
        }

        flash($deleted ? 'success' : 'error', $deleted ? 'Record deleted.' : 'That record no longer exists.');
        redirect('?route=' . $this->entity);
    }

    private function persist(?int $id, ?array $existing = null): void
    {
        $input = $_POST;
        $actor = require_login();
        if ($this->entity === 'bookings' && $actor['role'] !== 'admin') {
            $input['user_id'] = (string) $actor['user_id'];
            $input['client_name'] = $actor['username'];
            $input['status'] = $id === null ? 'pending' : (string) $existing['status'];
        }
        [$values, $errors] = Validator::entity($this->entity, $input, $id !== null);

        if ($this->entity === 'users') {
            if ($this->users->usernameOrEmailTaken($values['username'] ?? '', $values['email'] ?? '', $id)) {
                $errors['username'] = 'That username or email address is already in use.';
            }
        } else {
            foreach (['photographer_id', 'booking_id', 'user_id'] as $field) {
                $ownerId = $this->entity === 'galleries' && $field === 'booking_id'
                    && $actor['role'] === 'photographer' ? (int) $actor['user_id'] : null;
                if (isset($values[$field]) && $values[$field] !== ''
                    && !$this->catalog->referenceExists($field, (int) $values[$field], $ownerId)) {
                    $errors[$field] = 'The selected related record does not exist.';
                }
            }
        }

        if ($errors) {
            $this->showForm($id === null ? null : ['id' => $id], $input, $errors);
            return;
        }

        if ($this->entity === 'users') {
            $current = current_user();
            if ($id === (int) $current['user_id'] && $values['role'] !== 'admin') {
                flash('error', 'You cannot remove your own administrator role.');
                redirect('?route=users&action=edit&id=' . $id);
            }
            $existing = $id === null ? null : $this->users->find($id);
            if ($existing && $existing['role'] === 'admin' && $values['role'] !== 'admin'
                && $this->users->adminCount() <= 1) {
                flash('error', 'The last administrator must retain the administrator role.');
                redirect('?route=users&action=edit&id=' . $id);
            }
            $this->users->save($values, $id);
        } else {
            $this->catalog->save($values, $id);
        }

        flash('success', ucfirst($this->definition['singular']) . ($id === null ? ' created.' : ' updated.'));
        redirect('?route=' . $this->entity);
    }

    private function showForm(?array $record, array $old, array $errors = []): void
    {
        $options = [];
        if ($this->catalog) {
            foreach ($this->definition['fields'] as $field) {
                if (($field['type'] ?? '') === 'select' && isset($field['options'])) {
                    $ownerId = $this->entity === 'galleries' && current_user()['role'] === 'photographer'
                        ? (int) current_user()['user_id']
                        : null;
                    $options[$field['options']] = $this->catalog->options($field['options'], $ownerId);
                }
            }
        }
        render('entity/form', [
            'title' => ($record ? 'Edit ' : 'Add ') . $this->definition['singular'],
            'entity' => $this->entity,
            'definition' => $this->definition,
            'record' => $record,
            'old' => $old,
            'errors' => $errors,
            'options' => $options,
            'user' => current_user(),
        ]);
    }

    private function authorize(): array
    {
        return $this->entity === 'users' ? require_admin() : require_login();
    }

    private function authorizeMutation(): array
    {
        if ($this->entity === 'photographers') {
            return require_admin();
        }
        $user = $this->authorize();
        if ($this->entity === 'galleries' && $user['role'] === 'client') {
            $this->denyAccess('Clients can view galleries but cannot change them.');
        }
        return $user;
    }

    private function assertBookingAccess(array $booking, array $user): void
    {
        if ($this->entity === 'bookings' && $user['role'] !== 'admin'
            && (int) ($booking['user_id'] ?? 0) !== (int) $user['user_id']) {
            http_response_code(403);
            render('error', ['title' => 'Access denied', 'message' => 'You can only manage your own bookings.']);
            exit;
        }
    }

    private function assertGalleryAccess(array $gallery, array $user): void
    {
        if ($this->entity === 'galleries' && $user['role'] !== 'admin'
            && (int) ($gallery['booking_owner_id'] ?? 0) !== (int) $user['user_id']) {
            $this->denyAccess('You can only manage galleries for your own bookings.');
        }
    }

    private function denyAccess(string $message): never
    {
        http_response_code(403);
        render('error', ['title' => 'Access denied', 'message' => $message]);
        exit;
    }

    private function recordId(): int
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id < 1) {
            http_response_code(400);
            render('error', ['title' => 'Invalid record', 'message' => 'A valid record ID is required.']);
            exit;
        }
        return $id;
    }
}
