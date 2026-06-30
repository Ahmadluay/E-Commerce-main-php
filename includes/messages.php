<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/validation.php';

function messages_subjects(): array
{
    return ['Inquiry', 'Complaint', 'Suggestion'];
}

function messages_validate_payload(array $source): array
{
    $errors = [];
    $values = [
        'name' => validate_required_string($source, 'name', 'Name', $errors, 2, 100),
        'email' => validate_email_field($source, 'email', 'Email', $errors),
        'subject' => validate_enum_field($source, 'subject', 'Subject', $errors, messages_subjects()),
        'message' => validate_required_string($source, 'message', 'Message', $errors, 1, 5000),
    ];

    return ['values' => $values, 'errors' => $errors];
}

function messages_create(array $source): array
{
    $validated = messages_validate_payload($source);

    if (validation_has_errors($validated['errors'])) {
        return ['ok' => false, 'errors' => $validated['errors'], 'values' => $validated['values']];
    }

    db_execute(
        'INSERT INTO contacts (name, email, subject, message, is_read)
         VALUES (:name, :email, :subject, :message, 0)',
        $validated['values']
    );

    return ['ok' => true, 'message_id' => db_insert_id(), 'errors' => [], 'values' => $validated['values']];
}

function messages_list(bool $unreadFirst = true): array
{
    $order = $unreadFirst
        ? 'is_read ASC, submitted_at DESC, message_id DESC'
        : 'submitted_at DESC, message_id DESC';

    return db_fetch_all(
        'SELECT message_id, name, email, subject, message, is_read, submitted_at
         FROM contacts
         ORDER BY ' . $order
    );
}

function messages_unread_count(): int
{
    $row = db_fetch('SELECT COUNT(*) AS total FROM contacts WHERE is_read = 0');

    return (int) ($row['total'] ?? 0);
}

function messages_mark_read(int $messageId): bool
{
    return db_execute(
        'UPDATE contacts SET is_read = 1 WHERE message_id = :message_id',
        ['message_id' => $messageId]
    ) > 0;
}

function messages_delete(int $messageId): bool
{
    return db_execute(
        'DELETE FROM contacts WHERE message_id = :message_id',
        ['message_id' => $messageId]
    ) > 0;
}
