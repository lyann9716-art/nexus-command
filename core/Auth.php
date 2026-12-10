<?php
declare(strict_types=1);

final class Auth
{
    public static function register(PDO $pdo, string $username, string $email, string $password): array
    {
        $username = trim($username);
        $email = trim($email);

        if (!preg_match('/^[A-Za-z0-9_]{3,24}$/', $username)) {
            throw new InvalidArgumentException('Username must be 3–24 letters, numbers, or underscores.');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Enter a valid email address.');
        }
        if (strlen($password) < 8 || strlen($password) > 200) {
            throw new InvalidArgumentException('Password must be between 8 and 200 characters.');
        }

        $check = $pdo->prepare(
            'SELECT 1 FROM users WHERE username = :username
             OR (:email_filter <> \'\' AND email = :email_value) LIMIT 1'
        );
        $check->execute(['username' => $username, 'email_filter' => $email, 'email_value' => $email]);
        if ($check->fetchColumn()) {
            throw new DomainException('That username or email is already in use.');
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        if ($passwordHash === false) {
            throw new RuntimeException('Unable to secure the account password.');
        }

        try {
            $userId = self::createPlayer(
                $pdo,
                $username,
                $email !== '' ? $email : null,
                $passwordHash,
                false
            );
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                throw new DomainException('That username or email is already in use.', 0, $exception);
            }
            throw $exception;
        }
        Session::authenticate($userId, $username);

        return ['id' => $userId, 'username' => $username];
    }

    public static function login(PDO $pdo, string $username, string $password): array
    {
        $statement = $pdo->prepare(
            'SELECT id, username, password_hash FROM users WHERE username = :username AND is_guest = 0 LIMIT 1'
        );
        $statement->execute(['username' => trim($username)]);
        $user = $statement->fetch();

        if (!$user || !is_string($user['password_hash']) || !password_verify($password, $user['password_hash'])) {
            throw new DomainException('Username or password is incorrect.');
        }

        $userId = (int) $user['id'];
        $pdo->prepare('UPDATE users SET last_seen_at = UTC_TIMESTAMP() WHERE id = :id')->execute(['id' => $userId]);
        Session::authenticate($userId, (string) $user['username']);

        return ['id' => $userId, 'username' => (string) $user['username']];
    }

    public static function guest(PDO $pdo): array
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $username = 'Pilot-' . strtoupper(bin2hex(random_bytes(3)));
            try {
                $userId = self::createPlayer($pdo, $username, null, null, true);
                Session::authenticate($userId, $username);
                return ['id' => $userId, 'username' => $username];
            } catch (PDOException $exception) {
                if ($exception->getCode() !== '23000' || $attempt === 4) {
                    throw $exception;
                }
            }
        }

        throw new RuntimeException('Unable to create a guest account.');
    }

    public static function logout(): void
    {
        Session::logout();
    }

    private static function createPlayer(
        PDO $pdo,
        string $username,
        ?string $email,
        ?string $passwordHash,
        bool $isGuest
    ): int {
        $pdo->beginTransaction();
        try {
            $insert = $pdo->prepare(
                'INSERT INTO users (username, email, password_hash, is_guest)
                 VALUES (:username, :email, :password_hash, :is_guest)'
            );
            $insert->execute([
                'username' => $username,
                'email' => $email,
                'password_hash' => $passwordHash,
                'is_guest' => $isGuest ? 1 : 0,
            ]);
            $userId = (int) $pdo->lastInsertId();

            $pdo->prepare('INSERT INTO player_stats (user_id) VALUES (:user_id)')
                ->execute(['user_id' => $userId]);
            $pdo->prepare(
                'INSERT INTO player_upgrades (user_id, upgrade_id, level)
                 SELECT :user_id, id, 0 FROM upgrades'
            )->execute(['user_id' => $userId]);
            $pdo->prepare(
                'INSERT INTO player_missions (user_id, mission_id, progress, is_claimed)
                 SELECT :user_id, id, 0, 0 FROM missions'
            )->execute(['user_id' => $userId]);
            $pdo->prepare(
                'INSERT INTO player_heroes (user_id, hero_id, level, is_equipped)
                 VALUES (:user_id, 1, 1, 1)'
            )->execute(['user_id' => $userId]);

            $pdo->commit();
            return $userId;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }
}
