<?php
/* Email de félicitations lié au nombre de présents. Variables : $user, $context, $targetUrl, $appName. */
$prenom = h($user['prenom'] ?? '');
$label = h($context['label'] ?? 'Belle mobilisation');
$message = h($context['message'] ?? '');
$present = (int) ($context['present'] ?? 0);
$date = h($context['date'] ?? '');
$targetUrl = h($targetUrl);
$appName = h($appName ?? 'La Belle Église Internationale Franceville');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Félicitations - <?= $label ?></title>
</head>
<body style="margin:0;padding:0;background:#F3F4F8;font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F3F4F8;padding:32px 16px;">
    <tr><td align="center">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#FFFFFF;border-radius:16px;overflow:hidden;">
        <tr>
          <td style="background:#166534;padding:28px 32px;text-align:center;color:#FFFFFF;">
            <div style="font-size:20px;font-weight:800;">🎉 <?= $label ?></div>
            <div style="font-size:14px;margin-top:8px;"><?= $present ?> présent(s) - <?= $date ?></div>
          </td>
        </tr>
        <tr>
          <td style="padding:28px 32px;color:#374151;font-size:15px;line-height:1.6;">
            <p style="margin:0 0 14px;">Bonjour <?= $prenom ?>,</p>
            <p style="margin:0 0 20px;"><?= nl2br($message) ?></p>
            <p style="margin:0;text-align:center;">
              <a href="<?= $targetUrl ?>" style="display:inline-block;background:#166534;color:#FFFFFF;text-decoration:none;font-weight:700;padding:12px 24px;border-radius:8px;">Voir les détails</a>
            </p>
          </td>
        </tr>
        <tr>
          <td style="padding:18px 32px;border-top:1px solid #F0F1F5;color:#9CA3AF;font-size:12px;text-align:center;">
            <?= $appName ?>
          </td>
        </tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
