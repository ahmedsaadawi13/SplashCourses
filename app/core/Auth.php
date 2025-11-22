// FILE: /app/core/Auth.php
<?php

class Auth
{
    private static $instance = null;
    private $session;
    private $user = null;
    private $maxFailedAttempts = 5;
    private $lockoutTime = 900; // 15 minutes

    private function __construct()
    {
        $this->session = Session::getInstance();
        $this->loadUser();
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function loadUser()
    {
        $userId = $this->session->get('user_id');

        if ($userId) {
            $db = Database::getInstance();
            $sql = "SELECT * FROM users WHERE id = ? AND status = 'active'";
            $this->user = $db->fetchOne($sql, [$userId]);
        }
    }

    public function attempt($email, $password, $remember = false)
    {
        // Check if account is locked
        if ($this->isLocked($email)) {
            return [
                'success' => false,
                'message' => 'Account temporarily locked due to too many failed login attempts. Try again in 15 minutes.'
            ];
        }

        $db = Database::getInstance();
        $sql = "SELECT * FROM users WHERE email = ? AND status = 'active'";
        $user = $db->fetchOne($sql, [$email]);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $this->recordFailedAttempt($email);
            return [
                'success' => false,
                'message' => 'Invalid email or password.'
            ];
        }

        // Clear failed attempts
        $this->clearFailedAttempts($email);

        // Regenerate session ID to prevent session fixation
        session_regenerate_id(true);

        // Store user ID in session
        $this->session->set('user_id', $user['id']);
        $this->user = $user;

        // Update last login
        $db->execute("UPDATE users SET last_login_at = NOW() WHERE id = ?", [$user['id']]);

        // Log activity
        $this->logActivity($user['id'], $user['tenant_id'], 'user', $user['id'], 'login', 'User logged in');

        return [
            'success' => true,
            'user' => $user
        ];
    }

    public function check()
    {
        return $this->user !== null;
    }

    public function user()
    {
        return $this->user;
    }

    public function id()
    {
        return $this->user ? $this->user['id'] : null;
    }

    public function logout()
    {
        if ($this->user) {
            $this->logActivity(
                $this->user['id'],
                $this->user['tenant_id'],
                'user',
                $this->user['id'],
                'logout',
                'User logged out'
            );
        }

        $this->session->destroy();
        $this->user = null;
    }

    public function hasRole($roles)
    {
        if (!$this->check()) {
            return false;
        }

        if (!is_array($roles)) {
            $roles = [$roles];
        }

        return in_array($this->user['role'], $roles);
    }

    private function recordFailedAttempt($email)
    {
        $key = 'login_attempts_' . md5($email);
        $attempts = $this->session->get($key, []);

        $attempts[] = time();

        // Keep only recent attempts
        $attempts = array_filter($attempts, function($time) {
            return $time > (time() - $this->lockoutTime);
        });

        $this->session->set($key, $attempts);
    }

    private function clearFailedAttempts($email)
    {
        $key = 'login_attempts_' . md5($email);
        $this->session->remove($key);
    }

    private function isLocked($email)
    {
        $key = 'login_attempts_' . md5($email);
        $attempts = $this->session->get($key, []);

        // Filter recent attempts
        $recentAttempts = array_filter($attempts, function($time) {
            return $time > (time() - $this->lockoutTime);
        });

        return count($recentAttempts) >= $this->maxFailedAttempts;
    }

    private function logActivity($userId, $tenantId, $entityType, $entityId, $action, $description)
    {
        try {
            $db = Database::getInstance();
            $sql = "INSERT INTO activity_logs
                    (tenant_id, user_id, entity_type, entity_id, action, description, ip_address, user_agent, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";

            $db->execute($sql, [
                $tenantId,
                $userId,
                $entityType,
                $entityId,
                $action,
                $description,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);
        } catch (Exception $e) {
            error_log("Failed to log activity: " . $e->getMessage());
        }
    }
}
