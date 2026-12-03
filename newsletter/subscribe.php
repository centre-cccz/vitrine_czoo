<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') newsletter_json(405, ['ok' => false, 'message' => 'Méthode non autorisée.']);
if (isset($_SERVER['HTTP_ORIGIN'])) {
    $origin = rtrim((string) $_SERVER['HTTP_ORIGIN'], '/');
    if ($origin !== rtrim(newsletter_base_url(), '/')) newsletter_json(403, ['ok' => false, 'message' => 'Requête non autorisée.']);
}
if (trim((string) ($_POST['website'] ?? '')) !== '') newsletter_json(200, ['ok' => true, 'message' => 'Merci. Vérifiez votre boîte e-mail.']);
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$name = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) ($_POST['name'] ?? '')));
$consent = (string) ($_POST['consent'] ?? '') === '1';
if (!$consent || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254 || strlen($name) > 120)
    newsletter_json(422, ['ok' => false, 'message' => 'Vérifiez votre adresse e-mail et votre consentement.']);
try {
    $pdo = newsletter_db();
    $find = $pdo->prepare('SELECT id, status FROM newsletter_subscribers WHERE email = :email LIMIT 1');
    $find->execute([':email' => $email]); $existing = $find->fetch();
    if ($existing && $existing['status'] === 'active') newsletter_json(200, ['ok' => true, 'message' => 'Cette adresse est déjà inscrite à notre newsletter.']);
    $token = bin2hex(random_bytes(32)); $tokenHash = hash('sha256', $token);
    $unsubscribeToken = bin2hex(random_bytes(32)); $unsubscribeHash = hash('sha256', $unsubscribeToken);
    if ($existing) {
        $stmt = $pdo->prepare("UPDATE newsletter_subscribers SET name = :name, status = 'pending', confirmation_token_hash = :token, unsubscribe_token_hash = :unsubscribe, consent_at = CURRENT_TIMESTAMP, unsubscribed_at = NULL WHERE id = :id");
        $stmt->execute([':name' => $name, ':token' => $tokenHash, ':unsubscribe' => $unsubscribeHash, ':id' => $existing['id']]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO newsletter_subscribers (name,email,status,confirmation_token_hash,unsubscribe_token_hash,consent_at) VALUES (:name,:email,'pending',:token,:unsubscribe,CURRENT_TIMESTAMP)");
        $stmt->execute([':name' => $name, ':email' => $email, ':token' => $tokenHash, ':unsubscribe' => $unsubscribeHash]);
    }
    if (!newsletter_send_confirmation($email, $name, $token)) {
        error_log('CCCZ newsletter: confirmation email could not be sent.');
        newsletter_json(503, ['ok' => false, 'message' => 'Votre demande est enregistrée, mais le courriel de confirmation n’a pas pu être envoyé. Réessayez plus tard.']);
    }
    newsletter_json(200, ['ok' => true, 'message' => 'Un e-mail de confirmation vient de vous être envoyé. Validez votre adresse pour recevoir nos actualités.']);
} catch (Throwable $exception) {
    error_log('CCCZ newsletter subscription error: ' . $exception->getMessage());
    newsletter_json(500, ['ok' => false, 'message' => 'Le service d’inscription est momentanément indisponible. Réessayez plus tard.']);
}
