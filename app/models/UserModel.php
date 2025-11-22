// FILE: /app/models/UserModel.php
<?php

require_once __DIR__ . '/../core/Model.php';

class UserModel extends Model
{
    protected $table = 'users';

    public function findByEmail($email)
    {
        return $this->findBy('email', $email);
    }

    public function createUser($data)
    {
        if (isset($data['password'])) {
            $data['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
            unset($data['password']);
        }

        return $this->create($data);
    }

    public function updatePassword($userId, $newPassword, $tenantId = null)
    {
        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);

        return $this->update($userId, ['password_hash' => $passwordHash], $tenantId);
    }

    public function getByRole($role, $tenantId)
    {
        return $this->where(['role' => $role], $tenantId);
    }

    public function countByRole($role, $tenantId)
    {
        return $this->count($tenantId, ['role' => $role]);
    }

    public function getInstructors($tenantId)
    {
        return $this->getByRole('instructor', $tenantId);
    }

    public function getStudents($tenantId)
    {
        return $this->getByRole('student', $tenantId);
    }
}
