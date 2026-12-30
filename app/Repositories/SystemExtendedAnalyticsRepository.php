<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Query;

class SystemExtendedAnalyticsRepository
{
    public function analytics(string $from, string $to): array
    {
        $params = [$from, $to];
        $notificationsTime = Query::all("SELECT DATE_FORMAT(created_at,'%Y-%m-%d') AS day,type,COUNT(*) AS total FROM notifications WHERE created_at BETWEEN ? AND ? GROUP BY day,type ORDER BY day,type",$params);
        $notificationTypes = Query::all("SELECT type,COUNT(*) AS total FROM notifications WHERE created_at BETWEEN ? AND ? GROUP BY type ORDER BY total DESC,type",$params);
        $notificationRead = Query::all("SELECT type,SUM(is_read=1) AS read_count,COUNT(*) AS total FROM notifications WHERE created_at BETWEEN ? AND ? GROUP BY type",$params);
        $notificationRecipients = Query::all("SELECT CONCAT(u.prenom,' ',u.nom) AS label,SUM(n.is_read=1) AS read_count,COUNT(*) AS total FROM notifications n JOIN users u ON u.id=n.recipient_id WHERE n.created_at BETWEEN ? AND ? GROUP BY u.id,label ORDER BY total DESC,label LIMIT 15",$params);
        $pwaTime = Query::all("SELECT DATE(created_at) AS day,status,COUNT(*) AS total FROM pwa_sync_operations WHERE created_at BETWEEN ? AND ? GROUP BY day,status ORDER BY day,status",$params);
        $pwaActions = Query::all("SELECT op_type,op_action,COUNT(*) AS total FROM pwa_sync_operations WHERE created_at BETWEEN ? AND ? GROUP BY op_type,op_action ORDER BY op_type,op_action",$params);
        $pwaStatus = Query::all("SELECT status,result_code,COUNT(*) AS total FROM pwa_sync_operations WHERE created_at BETWEEN ? AND ? GROUP BY status,result_code",$params);
        $pwaAttempts = Query::all("SELECT attempts,COUNT(*) AS total FROM pwa_sync_operations WHERE created_at BETWEEN ? AND ? GROUP BY attempts ORDER BY attempts",$params);
        $pwaSchema = Query::all("SELECT schema_version,COUNT(*) AS total FROM pwa_sync_operations WHERE created_at BETWEEN ? AND ? GROUP BY schema_version ORDER BY schema_version",$params);
        $pwaEntities = Query::all("SELECT entity_type,COUNT(*) AS total FROM pwa_sync_operations WHERE created_at BETWEEN ? AND ? GROUP BY entity_type ORDER BY total DESC,entity_type",$params);
        $pwaUsers = Query::all("SELECT CONCAT(u.prenom,' ',u.nom) AS label,COUNT(*) AS total FROM pwa_sync_operations p JOIN users u ON u.id=p.user_id WHERE p.created_at BETWEEN ? AND ? GROUP BY u.id,label ORDER BY total DESC,label LIMIT 15",$params);
        return [
            'notifications_time' => $notificationsTime,
            'notification_types' => $notificationTypes,
            'notification_read' => $notificationRead,
            'notification_recipients' => $notificationRecipients,
            'pwa_time' => $pwaTime,
            'pwa_actions' => $pwaActions,
            'pwa_status' => $pwaStatus,
            'pwa_attempts' => $pwaAttempts,
            'pwa_schema' => $pwaSchema,
            'pwa_entities' => $pwaEntities,
            'pwa_users' => $pwaUsers,
        ];
    }
}
