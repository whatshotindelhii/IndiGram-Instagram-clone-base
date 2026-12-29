<?php
declare(strict_types=1);

function p4_notify(int $recipient, ?int $actor, string $type, ?int $entity, string $body): void {
    if ($recipient < 1 || ($actor !== null && $recipient === $actor)) return;
    $allowed = ['like','comment','follow','mention','message','cine_like','cine_comment'];
    if (!in_array($type, $allowed, true)) return;
    db()->prepare('INSERT INTO notifications(user_id,actor_id,type,entity_id,body) VALUES(?,?,?,?,?)')
        ->execute([$recipient, $actor, $type, $entity, mb_substr($body, 0, 255)]);
}

function p4_unread_messages(int $userId): int {
    $q = db()->prepare('SELECT COUNT(*) FROM dm_messages m JOIN dm_conversations c ON c.id=m.conversation_id WHERE m.sender_id<>? AND m.read_at IS NULL AND c.status="accepted" AND (c.user_one_id=? OR c.user_two_id=?)');
    $q->execute([$userId, $userId, $userId]); return (int)$q->fetchColumn();
}

function p4_other_user(array $conversation, int $userId): int {
    return (int)$conversation['user_one_id'] === $userId ? (int)$conversation['user_two_id'] : (int)$conversation['user_one_id'];
}

function p4_get_conversation(int $id, int $userId): ?array {
    $q = db()->prepare('SELECT c.*, u.id AS other_id,u.username AS other_username,u.full_name AS other_name,u.avatar AS other_avatar FROM dm_conversations c JOIN users u ON u.id=IF(c.user_one_id=?,c.user_two_id,c.user_one_id) WHERE c.id=? AND (c.user_one_id=? OR c.user_two_id=?)');
    $q->execute([$userId,$id,$userId,$userId]); return $q->fetch() ?: null;
}

function p4_start_conversation(int $senderId, int $targetId): int {
    if ($senderId < 1 || $targetId < 1 || $senderId === $targetId) {
        throw new InvalidArgumentException('Invalid message recipient.');
    }
    $one = min($senderId, $targetId); $two = max($senderId, $targetId);
    $q = db()->prepare('SELECT id,status,requested_by FROM dm_conversations WHERE user_one_id=? AND user_two_id=? LIMIT 1');
    $q->execute([$one,$two]); $row=$q->fetch();
    if ($row) {
        if ($row['status'] === 'rejected') {
            db()->prepare("UPDATE dm_conversations SET status='pending',requested_by=?,last_message_at=NOW() WHERE id=?")->execute([$senderId,$row['id']]);
        }
        return (int)$row['id'];
    }
    try {
        db()->prepare("INSERT INTO dm_conversations(user_one_id,user_two_id,requested_by,status,last_message_at) VALUES(?,?,?,'pending',NOW())")->execute([$one,$two,$senderId]);
        return (int)db()->lastInsertId();
    } catch (PDOException $e) {
        $q->execute([$one,$two]); $row=$q->fetch();
        if ($row) return (int)$row['id'];
        throw $e;
    }
}
