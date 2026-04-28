<?php
/*
 * This migration adds a notification_history table to track sent notifications.
 * This prevents duplicate notifications when cron runs multiple times on the same day.
 */

$db->exec('CREATE TABLE IF NOT EXISTS notification_history (
    id INTEGER PRIMARY KEY,
    user_id INTEGER NOT NULL,
    subscription_id INTEGER NOT NULL,
    payer_user_id INTEGER NOT NULL,
    next_payment_date TEXT NOT NULL,
    notification_date TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)');

$db->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_notification_history_unique 
    ON notification_history (user_id, subscription_id, payer_user_id, next_payment_date, notification_date)');

$db->exec('CREATE INDEX IF NOT EXISTS idx_notification_history_user 
    ON notification_history (user_id, notification_date)');
?>