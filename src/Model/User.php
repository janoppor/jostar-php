<?php

namespace Jostar\Php\Model;

use Jostar\Php\DB\Model;
use Jostar\Php\DB\Table;
use Jostar\Php\App;

class User extends Model {
    
    protected static string $table = 'users';

    protected static function table(): Table
    {
        return (new Table(App::path() .'/data', static::$table))->setModel(static::class);
    }

    public static function login($email, $password) {
        $users = static::all();
        foreach ($users as $user) {
            if (($user['email'] == $email) && ($user['state'] == 'active') && (password_verify($password, $user['password']))) {
                $_SESSION['user_id'] = $user['id'];
                self::setRememberMeCookie($user['id']);
                return true;
            }
        }
        return false;
    }

    public static function register($email, $password) {
        $users = static::all();
        foreach ($users as $user) {
            if ($user['email'] == $email) return null;
        }
        $id = count($users) + 1;
        $users[] = [
            'id' => $id,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_BCRYPT, [ 'cost' => 12 ]),
            'hash' => substr(md5($email . microtime(true)), 0, 16),
            'state' => 'new'
        ];
        file_put_contents(path() . '/data/users.json', json_encode($users, JSON_PRETTY_PRINT));
        return $id;
    }

    public static function confirm($hash) {
        $users = static::all();
        foreach ($users as $user) {
            if (($user['hash'] == $hash) && ($user['state'] == 'new')) {
                static::update([ 'state' => 'active' ], $user['id']);
                return true;
            }
        }
        return false;
    }

    public static function newPassword($hash, $password) {
        $user = static::where('hash', $hash)->first();
        if ($user) {
            static::update([
                'hash' => substr(md5($user['email'] . microtime(true)), 0, 16),
                'password' => password_hash($password, PASSWORD_BCRYPT, [ 'cost' => 12 ]),
            ], $user['id']);
            return true;
        }
        return false;
    }

    public static function logout() {
        unset($_SESSION['user_id']);
        setcookie('remember_me', '', time() - 3600, '/');
    }

    public static function id() {
        return $_SESSION['user_id'] ?? null;
    }

    public static function get() {
        if (!static::id()) return null;
        return static::find(static::id());
    }

    // Automatischer Login per Cookie
    public static function autoLogin() {
        if (isset($_SESSION['user_id'])) {
            return; // schon eingeloggt
        }

        if (!isset($_COOKIE['remember_me'])) {
            return; // kein Cookie
        }

        list($userId, $token) = explode(':', $_COOKIE['remember_me']);
        $user = static::find($userId);

        if (!$user || empty($user['remember_token'])) {
            return; // kein gültiger Token gespeichert
        }

        // Token validieren
        if ($token == $user['remember_token']) {
            // Auto-Login
            $_SESSION['user_id'] = $user['id'];

            // Sicherheit: Token rotieren
            //self::setRememberMeCookie($user['id']);
        }
    }

    // Cookie + DB speichern
    private static function setRememberMeCookie($userId) {
        $user = static::find($userId);
        if (!$user) return;
        if (isset($user['remember_token'])) {
            $token = $user['remember_token'];
        } else {
            $token = bin2hex(random_bytes(32)); // 64 Zeichen sicherer Token
            static::update($userId, [
                'remember_token' => $token
            ]);
        }

        // Cookie setzen (90 Tage)
        setcookie(
            'remember_me',
            $userId . ':' . $token,
            time() + 86400 * 90,
            '/',
            '',
            true,  // Secure: nur per HTTPS senden
            true   // HttpOnly: für JS nicht zugänglich
        );
    }
    
}