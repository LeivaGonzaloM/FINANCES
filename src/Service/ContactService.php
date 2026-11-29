<?php

namespace App\Service;

use App\Dto\ContactMessage;
use App\Entity\Notification;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Envía el mensaje del formulario público y deja una copia íntegra en el
 * centro de notificaciones de cada administrador.
 */
final readonly class ContactService
{
    public function __construct(
        private MailerInterface $mailer,
        private NotificationService $notifications,
        private RequestStack $requestStack,
        #[Autowire(param: 'app.contact_email')]
        private string $contactEmail,
    ) {
    }

    public function send(ContactMessage $message): void
    {
        $asunto = '' !== trim($message->asunto) ? trim($message->asunto) : 'Consulta general';
        $request = $this->requestStack->getCurrentRequest();

        $contexto = [
            'nombre' => trim($message->nombre),
            'email' => trim($message->email),
            'asunto' => $asunto,
            'contenido' => trim($message->mensaje),
            'ip' => $request?->getClientIp(),
            'userAgent' => $request?->headers->get('User-Agent'),
            'destinatario' => $this->contactEmail,
        ];

        $this->mailer->send($this->buildEmail($contexto, false));

        $admins = $this->notifications->admins();
        foreach ($admins as $admin) {
            $this->mailer->send($this->buildEmail($contexto, true, $admin->getEmail()));

            $this->notifications->create(
                $admin,
                Notification::TYPE_CONTACT,
                'Nuevo mensaje de contacto',
                \sprintf(
                    "%s (%s) envió un mensaje con asunto «%s».\n\nCopia del correo:\n%s",
                    $contexto['nombre'],
                    $contexto['email'],
                    $asunto,
                    $contexto['contenido'],
                ),
                $contexto,
            );
        }

        $this->notifications->flush();
    }

    /**
     * @param array<string, mixed> $contexto
     */
    private function buildEmail(array $contexto, bool $copiaAdmin, ?string $adminEmail = null): Email
    {
        $remitente = new Address($this->contactEmail, 'FINANCE$ Contacto');
        $email = (new Email())
            ->from($remitente)
            ->to($copiaAdmin && $adminEmail ? new Address($adminEmail) : $remitente)
            ->replyTo(new Address($contexto['email'], $contexto['nombre']))
            ->subject(\sprintf(
                '%s[FINANCE$] Contacto: %s',
                $copiaAdmin ? '[Copia administrador] ' : '',
                $contexto['asunto'],
            ))
            ->text(\sprintf(
                "Nombre: %s\nCorreo: %s\nAsunto: %s\nIP: %s\nUser-Agent: %s\n\nMensaje:\n%s",
                $contexto['nombre'],
                $contexto['email'],
                $contexto['asunto'],
                $contexto['ip'] ?? 'n/d',
                $contexto['userAgent'] ?? 'n/d',
                $contexto['contenido'],
            ))
            ->html(\sprintf(
                '<div style="font-family:Arial,sans-serif;background:#040709;color:#f5f5f5;padding:24px;border-radius:12px;">'
                .'<h2 style="color:#d4af37;margin:0 0 12px;">FINANCE$ · Contacto</h2>'
                .'<p><strong>Nombre:</strong> %s</p>'
                .'<p><strong>Correo:</strong> %s</p>'
                .'<p><strong>Asunto:</strong> %s</p>'
                .'<p><strong>IP:</strong> %s</p>'
                .'<p style="white-space:pre-wrap;background:rgba(255,255,255,.05);padding:14px;border-radius:8px;">%s</p>'
                .'</div>',
                htmlspecialchars((string) $contexto['nombre'], ENT_QUOTES, 'UTF-8'),
                htmlspecialchars((string) $contexto['email'], ENT_QUOTES, 'UTF-8'),
                htmlspecialchars((string) $contexto['asunto'], ENT_QUOTES, 'UTF-8'),
                htmlspecialchars((string) ($contexto['ip'] ?? 'n/d'), ENT_QUOTES, 'UTF-8'),
                htmlspecialchars((string) $contexto['contenido'], ENT_QUOTES, 'UTF-8'),
            ));

        return $email;
    }
}
