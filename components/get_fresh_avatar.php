<?php
/**
 * components/get_fresh_avatar.php
 *
 * Helper function to get fresh avatar from database
 *
 * Returns the current avatar filename from users table
 * or null if not set/found
 */

if (!function_exists('get_fresh_avatar')) {
    function get_fresh_avatar($conn, $userId) {
        if (!$conn || !$userId) {
            return null;
        }

        $stmt = $conn->prepare("SELECT avatar FROM users WHERE id = ? LIMIT 1");
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $row = $result->fetch_assoc()) {
            $avatar = $row['avatar'] ?? null;
            $stmt->close();
            return $avatar;
        }

        $stmt->close();
        return null;
    }
}
