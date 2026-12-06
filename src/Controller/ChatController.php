<?php

namespace App\Controller;

use App\Entity\Administracion;
use App\Entity\Administrador;
use App\Entity\Chat;
use App\Entity\Notificacion;
use App\Entity\Profesor;
use App\Entity\TutorLegal;
use App\Entity\Usuarios;
use App\Repository\ChatRepository;
use App\Repository\UsuariosRepository;
use App\Service\NotificacionService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/API_BASE/chat')]
final class ChatController extends AbstractApiController
{
    private const MAX_MENSAJE = 2000;
    private const LIMITE_POR_DEFECTO = 100;
    private const LIMITE_MAXIMO = 200;

    public function __construct(
        private readonly ChatRepository $chats,
        private readonly UsuariosRepository $usuarios,
        private readonly NotificacionService $notificaciones,
        private readonly EntityManagerInterface $entityManager,
        private readonly ValidatorInterface $validator,
    ) {
    }

    /**
     * Bandeja de entrada del usuario: un resumen por cada interlocutor.
     */
    #[Route('/{usuarioId}/conversaciones', name: 'api_chat_conversaciones', requirements: ['usuarioId' => '\d+'], methods: ['GET'])]
    public function conversaciones(int $usuarioId): JsonResponse
    {
        $usuario = $this->usuarios->find($usuarioId);

        if ($usuario === null) {
            return $this->json(['message' => 'Usuario no encontrado.'], JsonResponse::HTTP_NOT_FOUND);
        }

        $conversaciones = [];

        foreach ($this->chats->findInterlocutorIds($usuarioId) as $interlocutorId) {
            $interlocutor = $this->usuarios->find($interlocutorId);

            if ($interlocutor === null) {
                continue;
            }

            $ultimoMensaje = $this->chats->findUltimoMensajeEntre($usuarioId, $interlocutorId);

            $conversaciones[] = [
                'interlocutor' => $this->usuarioToArray($interlocutor),
                'ultimoMensaje' => $ultimoMensaje !== null ? $this->mensajeToArray($ultimoMensaje) : null,
                'noLeidos' => $this->chats->countNoLeidosEntre($usuarioId, $interlocutorId),
            ];
        }

        usort($conversaciones, static function (array $a, array $b): int {
            $fechaA = (string) ($a['ultimoMensaje']['fechaEnvio'] ?? '');
            $fechaB = (string) ($b['ultimoMensaje']['fechaEnvio'] ?? '');

            return strcmp($fechaB, $fechaA);
        });

        return $this->json([
            'usuario' => $this->usuarioToArray($usuario),
            'totalConversaciones' => \count($conversaciones),
            'noLeidos' => array_sum(array_map(static fn (array $conversacion): int => (int) $conversacion['noLeidos'], $conversaciones)),
            'conversaciones' => $conversaciones,
        ], JsonResponse::HTTP_OK);
    }

    /**
     * Conversación completa entre dos usuarios.
     */
    #[Route('/{usuarioId}/conversacion/{interlocutorId}', name: 'api_chat_conversacion', requirements: ['usuarioId' => '\d+', 'interlocutorId' => '\d+'], methods: ['GET'])]
    public function conversacion(int $usuarioId, int $interlocutorId, Request $request): JsonResponse
    {
        $usuario = $this->usuarios->find($usuarioId);

        if ($usuario === null) {
            return $this->json(['message' => 'Usuario no encontrado.'], JsonResponse::HTTP_NOT_FOUND);
        }

        $interlocutor = $this->usuarios->find($interlocutorId);

        if ($interlocutor === null) {
            return $this->json(['message' => 'Interlocutor no encontrado.'], JsonResponse::HTTP_NOT_FOUND);
        }

        if ($usuarioId === $interlocutorId) {
            return $this->respuestaErrores(['general' => ['No puedes abrir una conversación contigo mismo.']]);
        }

        $errores = [];
        $desde = $this->parseFechaOpcional($request->query->get('desde'), $errores);
        $limite = $this->parseEntero($request->query->get('limite'), self::LIMITE_POR_DEFECTO, 1, self::LIMITE_MAXIMO, 'limite', $errores);

        if ($errores !== []) {
            return $this->respuestaErrores($errores);
        }

        $mensajes = $this->chats->findConversacionEntre($usuarioId, $interlocutorId, $desde, $limite);

        return $this->json([
            'usuario' => $this->usuarioToArray($usuario),
            'interlocutor' => $this->usuarioToArray($interlocutor),
            'total' => \count($mensajes),
            'noLeidos' => $this->chats->countNoLeidosEntre($usuarioId, $interlocutorId),
            'puedeEscribir' => $this->puedeEscribir($usuario, $interlocutor),
            'mensajes' => array_map($this->mensajeToArray(...), $mensajes),
        ], JsonResponse::HTTP_OK);
    }

    /**
     * Envía un mensaje privado entre un tutor legal y un profesor.
     */
    #[Route('', name: 'api_chat_enviar', methods: ['POST'])]
    public function store(Request $request): JsonResponse
    {
        $datos = $this->jsonBody($request);
        $errores = [];

        $remitente = $this->resolverUsuario($datos['remitente'] ?? $datos['remitenteId'] ?? null, 'remitente', $errores);
        $destinatario = $this->resolverUsuario($datos['destinatario'] ?? $datos['destinatarioId'] ?? null, 'destinatario', $errores);
        $mensaje = $datos['mensaje'] ?? null;

        if (!\is_string($mensaje) || trim($mensaje) === '') {
            $errores['mensaje'][] = 'El mensaje es obligatorio.';
        } elseif (mb_strlen(trim($mensaje)) > self::MAX_MENSAJE) {
            $errores['mensaje'][] = sprintf('El mensaje no puede superar los %d caracteres.', self::MAX_MENSAJE);
        }

        if ($errores !== []) {
            return $this->respuestaErrores($errores);
        }

        if ($remitente === null || $destinatario === null || !\is_string($mensaje)) {
            return $this->respuestaErrores(['general' => ['No se han podido resolver los usuarios del mensaje.']]);
        }

        if ($remitente->getId() === $destinatario->getId()) {
            return $this->json(
                ['message' => 'El remitente y el destinatario no pueden ser el mismo usuario.'],
                JsonResponse::HTTP_CONFLICT
            );
        }

        if (!$this->esChatTutorProfesor($remitente, $destinatario)) {
            return $this->respuestaErrores(
                ['general' => ['El chat individual solo está disponible entre un tutor legal y un profesor.']],
                JsonResponse::HTTP_UNPROCESSABLE_ENTITY,
                'Conversación no permitida.'
            );
        }

        $tutor = $remitente instanceof TutorLegal ? $remitente : $destinatario;
        $profesor = $remitente instanceof Profesor ? $remitente : $destinatario;

        if (!$this->estanVinculados($tutor, $profesor)) {
            return $this->json(
                ['message' => 'El tutor legal y el profesor no están vinculados, no es posible iniciar la conversación.'],
                JsonResponse::HTTP_FORBIDDEN
            );
        }

        $chat = (new Chat())
            ->setRemitente($remitente)
            ->setDestinatario($destinatario)
            ->setMensaje(trim($mensaje));

        $violaciones = $this->validator->validate($chat);

        if (\count($violaciones) > 0) {
            return $this->respuestaErrores($this->erroresDeValidacion($violaciones));
        }

        $this->entityManager->persist($chat);
        $this->entityManager->flush();

        $this->notificaciones->notificarMensaje(
            $destinatario,
            $this->nombreCompleto($remitente),
            trim($mensaje),
            $chat->getId()
        );

        return $this->json(
            $this->mensajeToArray($chat),
            JsonResponse::HTTP_CREATED,
            ['Location' => $this->generateUrl('api_chat_conversacion', [
                'usuarioId' => $remitente->getId(),
                'interlocutorId' => $destinatario->getId(),
            ])]
        );
    }

    /**
     * Marca como leídos todos los mensajes pendientes de un interlocutor.
     */
    #[Route('/{usuarioId}/conversacion/{interlocutorId}/leidos', name: 'api_chat_leidos', requirements: ['usuarioId' => '\d+', 'interlocutorId' => '\d+'], methods: ['POST'])]
    public function marcarLeidos(int $usuarioId, int $interlocutorId): JsonResponse
    {
        if ($this->usuarios->find($usuarioId) === null) {
            return $this->json(['message' => 'Usuario no encontrado.'], JsonResponse::HTTP_NOT_FOUND);
        }

        if ($this->usuarios->find($interlocutorId) === null) {
            return $this->json(['message' => 'Interlocutor no encontrado.'], JsonResponse::HTTP_NOT_FOUND);
        }

        $actualizados = $this->chats->marcarComoLeidos($usuarioId, $interlocutorId);

        if ($actualizados > 0) {
            $this->entityManager->flush();
        }

        return $this->json([
            'message' => 'Mensajes marcados como leídos.',
            'actualizados' => $actualizados,
            'noLeidos' => $this->chats->countNoLeidosEntre($usuarioId, $interlocutorId),
        ], JsonResponse::HTTP_OK);
    }

    /**
     * Elimina un mensaje propio.
     */
    #[Route('/mensajes/{id}', name: 'api_chat_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function destroy(int $id, Request $request): Response
    {
        $chat = $this->chats->find($id);

        if ($chat === null) {
            return $this->json(['message' => 'Mensaje no encontrado.'], JsonResponse::HTTP_NOT_FOUND);
        }

        $usuarioId = $request->query->get('usuario');

        if ($usuarioId === null || $usuarioId === '' || !ctype_digit((string) $usuarioId)) {
            return $this->respuestaErrores(['usuario' => ['Debes indicar con el parámetro "usuario" quién elimina el mensaje.']]);
        }

        if ($chat->getRemitente()?->getId() !== (int) $usuarioId) {
            return $this->json(['message' => 'Solo el remitente puede eliminar el mensaje.'], JsonResponse::HTTP_FORBIDDEN);
        }

        $this->entityManager->remove($chat);
        $this->entityManager->flush();

        return new Response('', Response::HTTP_NO_CONTENT);
    }

    private function esChatTutorProfesor(Usuarios $primero, Usuarios $segundo): bool
    {
        return ($primero instanceof TutorLegal && $segundo instanceof Profesor)
            || ($primero instanceof Profesor && $segundo instanceof TutorLegal);
    }

    /**
     * Un tutor y un profesor están vinculados si ya chatean o si el profesor imparte
     * clase en el aula de algún alumno del tutor.
     */
    private function estanVinculados(TutorLegal $tutor, Profesor $profesor): bool
    {
        if ($tutor->getChatea()->contains($profesor)) {
            return true;
        }

        $aula = $profesor->getImparte();

        if ($aula === null) {
            return false;
        }

        foreach ($tutor->getResponsable() as $alumno) {
            if ($alumno->getAulaCodigo()?->getId() === $aula->getId()) {
                return true;
            }
        }

        return false;
    }

    private function puedeEscribir(Usuarios $usuario, Usuarios $interlocutor): bool
    {
        if (!$this->esChatTutorProfesor($usuario, $interlocutor)) {
            return false;
        }

        $tutor = $usuario instanceof TutorLegal ? $usuario : $interlocutor;
        $profesor = $usuario instanceof Profesor ? $usuario : $interlocutor;

        return $this->estanVinculados($tutor, $profesor);
    }

    /**
     * @param array<string, string[]> $errores
     */
    private function resolverUsuario(mixed $valor, string $campo, array &$errores): ?Usuarios
    {
        if ($valor === null || $valor === '') {
            $errores[$campo][] = sprintf('El identificador del %s es obligatorio.', $campo);
            return null;
        }

        if (!\is_int($valor) && !(\is_string($valor) && ctype_digit($valor))) {
            $errores[$campo][] = sprintf('El identificador del %s no es válido.', $campo);
            return null;
        }

        $usuario = $this->usuarios->find((int) $valor);

        if ($usuario === null) {
            $errores[$campo][] = sprintf('El %s indicado no existe.', $campo);
        }

        return $usuario;
    }

    private function nombreCompleto(Usuarios $usuario): string
    {
        $conNombre = $usuario instanceof TutorLegal || $usuario instanceof Profesor;
        $completo = $conNombre ? trim((string) $usuario->getNombre() . ' ' . (string) $usuario->getApellidos()) : '';

        return $completo !== '' ? $completo : (string) $usuario->getCorreoElectronico();
    }

    /**
     * @param array<string, string[]> $errores
     */
    private function parseFechaOpcional(mixed $valor, array &$errores): ?\DateTimeImmutable
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (!\is_string($valor)) {
            $errores['desde'][] = 'La fecha no es válida. Usa el formato YYYY-MM-DD o ISO 8601.';
            return null;
        }

        try {
            return new \DateTimeImmutable(trim($valor));
        } catch (\Exception) {
            $errores['desde'][] = 'La fecha no es válida. Usa el formato YYYY-MM-DD o ISO 8601.';
            return null;
        }
    }

    /**
     * @param array<string, string[]> $errores
     */
    private function parseEntero(mixed $valor, int $defecto, int $minimo, int $maximo, string $campo, array &$errores): int
    {
        if ($valor === null || $valor === '') {
            return $defecto;
        }

        if (!\is_int($valor) && !(\is_string($valor) && ctype_digit($valor))) {
            $errores[$campo][] = sprintf('El parámetro %s debe ser un número entero.', $campo);
            return $defecto;
        }

        $numero = (int) $valor;

        if ($numero < $minimo || $numero > $maximo) {
            $errores[$campo][] = sprintf('El parámetro %s debe estar entre %d y %d.', $campo, $minimo, $maximo);
            return $defecto;
        }

        return $numero;
    }

    private function rolDe(Usuarios $usuario): string
    {
        return match (true) {
            $usuario instanceof TutorLegal => 'tutor_legal',
            $usuario instanceof Profesor => 'profesor',
            $usuario instanceof Administracion => 'administracion',
            $usuario instanceof Administrador => 'administrador',
            default => 'usuario',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function usuarioToArray(Usuarios $usuario): array
    {
        $conNombre = $usuario instanceof TutorLegal || $usuario instanceof Profesor;

        return [
            'id' => $usuario->getId(),
            'correoElectronico' => $usuario->getCorreoElectronico(),
            'rol' => $this->rolDe($usuario),
            'nombre' => $conNombre ? $usuario->getNombre() : null,
            'apellidos' => $conNombre ? $usuario->getApellidos() : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mensajeToArray(Chat $chat): array
    {
        return [
            'id' => $chat->getId(),
            'remitente' => $chat->getRemitente()?->getId(),
            'destinatario' => $chat->getDestinatario()?->getId(),
            'mensaje' => $chat->getMensaje(),
            'fechaEnvio' => $chat->getFechaEnvio()?->format(\DATE_ATOM),
            'leida' => $chat->isLeida(),
        ];
    }
}
