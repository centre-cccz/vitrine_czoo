<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/db.php';

const NEWSLETTER_SENDER = 'noreply@ccclezoo.cd';
const NEWSLETTER_NAME = 'Centre culturel congolais Le Zoo';

function newsletter_db(): PDO { return Database::getInstance()->getConnection(); }
function newsletter_base_url(): string {
    $production = (getenv('APP_ENV') ?: 'development') === 'production';
    if ($production) {
        $url = rtrim((string) getenv('APP_URL'), '/');
        if ($url !== 'https://ccclezoo.cd') {
            throw new RuntimeException('Production application URL is invalid.');
        }
        return $url;
    }
    $url = rtrim((string) (getenv('APP_URL') ?: 'http://127.0.0.1:8080'), '/');
    return preg_match('~^https?://[a-z0-9.-]+(?::[0-9]+)?$~i', $url) ? $url : 'http://127.0.0.1:8080';
}
function newsletter_json(int $status, array $payload): never {
    http_response_code($status); header('Content-Type: application/json; charset=UTF-8'); header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit;
}
function newsletter_send(string $to, string $subject, string $html, string $plain): bool {
    $boundary = 'cccz-' . bin2hex(random_bytes(12));
    $headers = ['From' => NEWSLETTER_NAME . ' <' . NEWSLETTER_SENDER . '>', 'Reply-To' => 'contact@ccclezoo.cd',
        'MIME-Version' => '1.0', 'Content-Type' => 'multipart/alternative; boundary="' . $boundary . '"', 'X-Mailer' => 'CCCZ Newsletter'];
    $plainEncoded = chunk_split(base64_encode($plain));
    $htmlEncoded = chunk_split(base64_encode($html));
    $body = "--{$boundary}\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n{$plainEncoded}"
        . "--{$boundary}\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n{$htmlEncoded}"
        . "--{$boundary}--";
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    return mail($to, $encodedSubject, $body, $headers);
}
function newsletter_email_shell(string $title, string $content): string {
    $title = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $base = htmlspecialchars(newsletter_base_url(), ENT_QUOTES, 'UTF-8');
    return '<!doctype html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
      . '<body style="margin:0;padding:24px 12px;background:#f3f5f2;font-family:Arial,Helvetica,sans-serif;color:#26352c"><div style="max-width:620px;margin:0 auto;background:#fff;border-radius:14px;overflow:hidden;border:1px solid #e4e9e4">'
      . '<div style="background:#0f6b3a;padding:26px 30px;text-align:center"><div style="font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#e5d39b">Centre culturel congolais</div><div style="font-size:25px;font-weight:700;color:#fff;margin-top:6px">« Le Zoo »</div><div style="height:3px;width:56px;background:#d4af37;margin:16px auto 0"></div></div>'
      . '<div style="padding:32px 30px"><h1 style="font-size:23px;line-height:1.3;color:#0f6b3a;margin:0 0 18px">' . $title . '</h1>' . $content . '</div>'
      . '<div style="background:#f7f8f6;padding:22px 30px;text-align:center;font-size:12px;line-height:1.7;color:#66736a"><strong style="color:#0f6b3a">La culture, c’est l’âme d’une nation.</strong><br>Avenue Kasa-Vubu nº 01, Gombe, Kinshasa, RDC<br><a href="mailto:contact@ccclezoo.cd" style="color:#0f6b3a">contact@ccclezoo.cd</a> · +243 81 82 59 999<br><a href="' . $base . '" style="color:#0f6b3a">Site officiel du Centre</a></div></div></body></html>';
}
function newsletter_send_confirmation(string $email, string $name, string $token): bool {
    $url = newsletter_base_url() . '/newsletter/confirm.php?token=' . rawurlencode($token);
    $greeting = $name !== '' ? 'Bonjour ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ',' : 'Bonjour,';
    $content = '<p style="font-size:15px;line-height:1.7">' . $greeting . '</p><p style="font-size:15px;line-height:1.7">Merci pour votre intérêt envers le Centre culturel congolais « Le Zoo ». Pour confirmer votre inscription et recevoir nos actualités culturelles, veuillez valider votre adresse e-mail.</p>'
      . '<p style="text-align:center;margin:28px 0"><a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#0f6b3a;color:#fff;text-decoration:none;font-weight:bold;padding:14px 24px;border-radius:7px">Confirmer mon inscription</a></p><p style="font-size:12px;color:#68756c;line-height:1.6">Si vous n’êtes pas à l’origine de cette demande, ignorez simplement ce message.</p>';
    return newsletter_send($email, 'Confirmez votre inscription à la newsletter du CCCZ', newsletter_email_shell('Encore une étape pour nous rejoindre', $content), "Confirmez votre inscription au Centre culturel congolais Le Zoo : {$url}");
}
function newsletter_send_welcome(string $email, string $name, string $unsubscribeToken): bool {
    $url = newsletter_base_url() . '/newsletter/unsubscribe.php?token=' . rawurlencode($unsubscribeToken);
    $greeting = $name !== '' ? 'Bonjour ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ',' : 'Bonjour,';
    $content = '<p style="font-size:15px;line-height:1.7">' . $greeting . '</p><p style="font-size:15px;line-height:1.7">Votre inscription est confirmée. Nous sommes heureux de vous accueillir dans la communauté du Centre culturel congolais « Le Zoo ».</p>'
      . '<p style="font-size:15px;line-height:1.7">Vous recevrez nos actualités, les annonces de spectacles et d’expositions, les ateliers, les appels à projets ainsi que les temps forts de la vie culturelle à Kinshasa.</p>'
      . '<div style="background:#f4f7f2;border-left:4px solid #d4af37;padding:16px 18px;margin:24px 0"><strong style="color:#0f6b3a">Restons en lien</strong><br><span style="font-size:14px;line-height:1.7">Découvrez nos activités sur le site officiel et venez partager la culture avec nous.</span></div>'
      . '<p style="font-size:13px;line-height:1.7">Vous pouvez vous désinscrire à tout moment en utilisant <a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" style="color:#0f6b3a">ce lien personnel</a>.</p>';
    return newsletter_send($email, 'Bienvenue dans la communauté du CCCZ', newsletter_email_shell('Bienvenue au Centre culturel congolais « Le Zoo »', $content), "Bienvenue au Centre culturel congolais Le Zoo. Votre inscription est confirmée. Désinscription : {$url}");
}
