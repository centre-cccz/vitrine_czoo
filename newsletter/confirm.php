<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
$token = trim((string) ($_GET['token'] ?? ''));
if (!preg_match('/^[a-f0-9]{64}$/', $token)) { http_response_code(400); $message = 'Lien de confirmation invalide.'; }
else {
 try {
  $pdo = newsletter_db();
  $stmt = $pdo->prepare('SELECT id,email,name,status,created_at FROM newsletter_subscribers WHERE confirmation_token_hash = :token LIMIT 1');
  $stmt->execute([':token' => hash('sha256', $token)]); $subscriber = $stmt->fetch();
  if (!$subscriber) $message = 'Ce lien est invalide ou a déjà été utilisé.';
  elseif ($subscriber['status'] === 'pending' && strtotime((string) $subscriber['created_at']) < time() - 86400) $message = 'Ce lien de confirmation a expiré. Inscrivez-vous de nouveau.';
  elseif ($subscriber['status'] === 'active') $message = 'Votre adresse est déjà confirmée. Merci de suivre le Centre !';
  else {
   $update = $pdo->prepare("UPDATE newsletter_subscribers SET status='active', confirmed_at=CURRENT_TIMESTAMP, confirmation_token_hash=NULL WHERE id=:id");
   $update->execute([':id' => $subscriber['id']]);
   $unsubscribeToken = bin2hex(random_bytes(32));
   $save = $pdo->prepare('UPDATE newsletter_subscribers SET unsubscribe_token_hash=:token WHERE id=:id');
   $save->execute([':token' => hash('sha256', $unsubscribeToken), ':id' => $subscriber['id']]);
   $sent = newsletter_send_welcome($subscriber['email'], (string)$subscriber['name'], $unsubscribeToken);
   if (!$sent) error_log('CCCZ newsletter: welcome email could not be sent.');
   $message = $sent ? 'Votre inscription est confirmée. Votre message de bienvenue vient de vous être envoyé.' : 'Votre inscription est confirmée. Le message de bienvenue n’a pas pu être envoyé immédiatement ; notre équipe vérifiera le service e-mail.';
  }
 } catch (Throwable $exception) { error_log('CCCZ newsletter confirmation error: '.$exception->getMessage()); http_response_code(500); $message='Une erreur est survenue. Veuillez réessayer plus tard.'; }
}
?><!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Confirmation newsletter — CCCZ</title><style>body{margin:0;background:#f3f5f2;font-family:Arial,sans-serif;color:#26352c}.panel{max-width:620px;margin:9vh auto;padding:42px 32px;background:#fff;border-radius:16px;text-align:center;box-shadow:0 12px 36px #153b2512}.panel h1{color:#0f6b3a}.panel a{color:#0f6b3a}</style></head><body><main class="panel"><p style="color:#d4af37;font-weight:bold">CENTRE CULTUREL CONGOLAIS « LE ZOO »</p><h1>Newsletter</h1><p><?= htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><p><a href="../accueil.html">Retour au site du Centre</a></p></main></body></html>
