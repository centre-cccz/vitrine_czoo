<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
$token = trim((string) ($_REQUEST['token'] ?? ''));
if (!preg_match('/^[a-f0-9]{64}$/', $token)) { http_response_code(400); $message='Lien de désinscription invalide.'; }
else {
 $message='';
 if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  try {
   $stmt = newsletter_db()->prepare("UPDATE newsletter_subscribers SET status='unsubscribed', unsubscribed_at=CURRENT_TIMESTAMP, unsubscribe_token_hash=NULL WHERE unsubscribe_token_hash=:token AND status='active'");
   $stmt->execute([':token'=>hash('sha256',$token)]);
   $message = $stmt->rowCount() > 0 ? 'Votre désinscription a bien été prise en compte.' : 'Ce lien est invalide ou cette adresse est déjà désinscrite.';
  } catch (Throwable $exception) { error_log('CCCZ newsletter unsubscribe error: '.$exception->getMessage()); http_response_code(500); $message='Une erreur est survenue. Veuillez réessayer plus tard.'; }
  }
}
  ?><!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Désinscription — CCCZ</title><style>body{margin:0;padding:24px;background:#f3f5f2;font-family:Arial,sans-serif;color:#26352c}.panel{max-width:560px;margin:8vh auto;padding:36px;background:#fff;border-radius:14px;text-align:center}.panel h1{color:#0f6b3a}button{background:#0f6b3a;color:white;border:0;border-radius:7px;padding:13px 22px;font-weight:bold;cursor:pointer}</style></head><body><main class="panel"><h1>Désinscription newsletter</h1><?php if ($message !== ''): ?><p><?= htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><?php else: ?><p>Souhaitez-vous vraiment ne plus recevoir les actualités du Centre culturel congolais « Le Zoo » ?</p><form method="post"><input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>"><button type="submit">Confirmer ma désinscription</button></form><?php endif; ?><p><a href="../accueil.html">Retour au site</a></p></main></body></html>
