<?php
require_once 'config.php';

class Session {
    public static function init() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    public static function set($key, $value) {
        $_SESSION[$key] = $value;
    }
    
    public static function get($key, $default = null) {
        return isset($_SESSION[$key]) ? $_SESSION[$key] : $default;
    }
    
    public static function has($key) {
        return isset($_SESSION[$key]);
    }
    
    public static function delete($key) {
        if (isset($_SESSION[$key])) {
            unset($_SESSION[$key]);
        }
    }
    
    public static function destroy() {
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
        session_destroy();
    }
    
    public static function isAuthenticated() {
        return self::has('user_id');
    }
    
    public static function hasRole($role) {
        return self::get('user_role') === $role;
    }
    
    public static function isAdmin() {
        return self::hasRole('admin');
    }
    
    public static function isMedecin() {
        return self::hasRole('medecin');
    }
    
    public static function isReceptionniste() {
        return self::hasRole('receptionniste');
    }
    
    public static function isCaissier() {
        return self::hasRole('caissier');
    }
    
    // Message flash
    public static function setFlash($type, $message) {
        self::set('flash_' . $type, $message);
    }
    
    public static function getFlash($type) {
        $message = self::get('flash_' . $type);
        self::delete('flash_' . $type);
        return $message;
    }
}
?>