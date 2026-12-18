<?php

/** Create the activity table when the feature is first used. */
function ensureUserActivityTable(mysqli $conn): void
{
    $conn->query(
        "CREATE TABLE IF NOT EXISTS user_activity (
            activity_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            username VARCHAR(100) NOT NULL,
            activity_type VARCHAR(20) NOT NULL,
            happened_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_activity_happened_at (happened_at),
            INDEX idx_user_activity_user_id (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

function recordUserActivity(mysqli $conn, ?int $userId, string $username, string $activityType): void
{
    ensureUserActivityTable($conn);
    $stmt = $conn->prepare('INSERT INTO user_activity (user_id, username, activity_type) VALUES (?, ?, ?)');
    $stmt->bind_param('iss', $userId, $username, $activityType);
    $stmt->execute();
    $stmt->close();
}
