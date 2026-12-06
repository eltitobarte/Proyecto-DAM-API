<?php

namespace App\Controller;

use App\Entity\Administracion;
use App\Entity\Administrador;
use App\Entity\Notificacion;
use App\Entity\Profesor;
use App\Entity\TutorLegal;
use App\Entity\Usuarios;
use App\Repository\NotificacionRepository;
use App\Repository\UsuariosRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/API_BASE/notificaciones')]
final class NotificacionController extends AbstractApiController
{
    private const LIMITE_POR_DEFECTO = 20;
    private const LIMITE_MAXIMO = 100;

    public function __construct(
        private readonly NotificacionRepository $notificaciones,
        private readonly UsuariosRepository $usuarios,
        private readonly EntityManagerInterface $entityManager,
        private readonly ValidatorInterface $validator,
    ) {
    }

    /**
     * Panel de notificaciones del usuario.
     */
    #[Route('/{usuarioId}', name: 'api_notificaciones_panel', requirements: ['usuarioId' => '\d+'], methods: ['GET'])]
    public function panel(int $usuarioId, Request $request): JsonResponse
    {
        $usuario = $this->usuarios->find($usuarioId);

        if ($usuario === null) {
            return $this->json(['message' => 'Usuario no encontrado.'], JsonResponse::HTTP_NOT_FOUND);
        }

        $errores = [];
        $leida = null;
        $leidaParam = $request->query->get('leida');

        if ($leidaParam !== null && $leidaParam !== '') {
            $leida = $this->parseBoolean($leidaParam);

            if ($leida === null) {
                $errores['leida'][] = 'El parámetro leida debe ser un valor booleano.';
            }
        }

        $tipo = $request->query->get('tipo');

        if ($tipo !== null && $tipo !== '' && (!\is_string($tipo) || !\in_array($tipo, Notificacion::TIPOS, true))) {
            $errores['tipo'][] = sprintf('El tipo debe ser uno de: %s.', implode(', ', Notificacion::TIPOS));
            $tipo = null;
        }

        $pagina = $this->parseEntero($request->query->get('pagina'), 1, 1, 100000, 'pagina', $errores);
        $limite = $this->parseEntero($request->query->get('limite'), self::LIMITE_POR_DEFECTO, 1, self::LIMITE_MAXIMO, 'limite', $errores);

        if ($errores !== []) {
            return $this->respuestaErrores($errores);
        }

        $tipoFiltro = \is_string($tipo) && $tipo !== '' ? $tipo : null;
        $total = $this->notificaciones->countPanelByUsuario($usuarioId, $leida, $tipoFiltro);
        $listado = $this->notificaciones->findPanelByUsuario(
            $usuarioId,
            $leida,
            $tipoFiltro,
            $limite,
            ($pagina - 1) * $limite
        );

        return $this->json([
            'usuario' => $this->usuarioToArray($usuario),
            'total' => $total,
            'noLeidas' => $this->notificaciones->countNoLeidas($usuarioId),
            'pagina' => $pagina,
            'limite' => $limite,
            'paginas' => (int) ceil($total / $limite),
            'notificaciones' => array_map($this->notificacionToArray(...), $listado),
        ], JsonResponse::HTTP_OK);
    }

    /**
     * Resumen numérico para la campana del panel.
     */
    #[Route('/{usuarioId}/resumen', name: 'api_notificaciones_resumen', requirements: ['usuarioId' => '\d+'], methods: ['GET'])]
    public function resumen(int $usuarioId): JsonResponse
    {
        $usuario = $this->usuarios->find($usuarioId);

        if ($usuario === null) {
            return $this->json(['message' => 'Usuario no encontrado.'], JsonResponse::HTTP_NOT_FOUND);
        }

        $total = $this->notificaciones->countPanelByUsuario($usuarioId);
        $noLeidas = $this->notificaciones->countNoLeidas($usuarioId);

        return $this->json([
            'usuario' => $this->usuarioToArray($usuario),
            'total' => $total,
            'leidas' => $total - $noLeidas,
            'noLeidas' => $noLeidas,
            'porTipo' => $this->notificaciones->contarPorTipo($usuarioId),
            'noLeidasPorTipo' => $this->notificaciones->contarNoLeidasPorTipo($usuarioId),
        ], JsonResponse::HTTP_OK);
    }

    /**
     * Crea una notificación interna para un usuario.
     */
    #[Route('', name: 'api_notificaciones_create', methods: ['POST'])]
    public function store(Request $request): JsonResponse
    {
        $datos = $this->jsonBody($request);
        $errores = [];

        $destinatario = $this->resolverUsuario($datos['destinatario'] ?? $datos['usuario'] ?? null, 'destinatario', $errores);
        $tipo = $datos['tipo'] ?? Notificacion::TIPO_SISTEMA;
        $titulo = $datos['titulo'] ?? null;
        $mensaje = $datos['mensaje'] ?? null;
        $referencia = $datos['referencia'] ?? null;

        if (!\is_string($tipo) || !\in_array($tipo, Notificacion::TIPOS, true)) {
            $errores['tipo'][] = sprintf('El tipo debe ser uno de: %s.', implode(', ', Notificacion::TIPOS));
        }

        if (!\is_string($titulo) || trim($titulo) === '') {
            $errores['titulo'][] = 'El título de la notificación es obligatorio.';
        }

        if (!\is_string($mensaje) || trim($mensaje) === '') {
            $errores['mensaje'][] = 'El mensaje de la notificación es obligatorio.';
        }

        if ($referencia !== null && !\is_string($referencia)) {
            $errores['referencia'][] = 'La referencia debe ser un texto.';
        }

        if ($errores !== [] || $destinatario === null || !\is_string($tipo) || !\is_string($titulo) || !\is_string($mensaje)) {
            if ($errores === []) {
                $errores['general'][] = 'No se han podido validar los datos de la notificación.';
            }

            return $this->respuestaErrores($errores);
        }

        $notificacion = (new Notificacion())
            ->setDestinatario($destinatario)
            ->setTipo($tipo)
            ->setTitulo(trim($titulo))
            ->setMensaje(trim($mensaje))
            ->setReferencia(\is_string($referencia) ? trim($referencia) : null);

        $violaciones = $this->validator->validate($notificacion);

        if (\count($violaciones) > 0) {
            return $this->respuestaErrores($this->erroresDeValidacion($violaciones));
        }

        $this->entityManager->persist($notificacion);
        $this->entityManager->flush();

        return $this->json(
            $this->notificacionToArray($notificacion),
            JsonResponse::HTTP_CREATED,
            ['Location' => $this->generateUrl('api_notificaciones_panel', ['usuarioId' => $destinatario->getId()])]
        );
    }

    /**
     * Marca una notificación como leída o pendiente.
     */
    #[Route('/{usuarioId}/{id}', name: 'api_notificaciones_update', requirements: ['usuarioId' => '\d+', 'id' => '\d+'], methods: ['PATCH', 'PUT'])]
    public function update(int $usuarioId, int $id, Request $request): JsonResponse
    {
        $notificacion = $this->notificaciones->find($id);

        if ($notificacion === null) {
            return $this->json(['message' => 'Notificación no encontrada.'], JsonResponse::HTTP_NOT_FOUND);
        }

        if ($notificacion->getDestinatario()?->getId() !== $usuarioId) {
            return $this->json(['message' => 'La notificación no pertenece a este usuario.'], JsonResponse::HTTP_FORBIDDEN);
        }

        $datos = $this->jsonBody($request);
        $leida = $this->parseBoolean($datos['leida'] ?? null);

        if ($leida === null) {
            return $this->respuestaErrores(['leida' => ['El campo leida es obligatorio y debe ser un valor booleano.']]);
        }

        $notificacion->setLeida($leida);
        $this->entityManager->flush();

        return $this->json($this->notificacionToArray($notificacion), JsonResponse::HTTP_OK);
    }

    /**
     * Marca como leídas todas las notificaciones pendientes del usuario.
     */
    #[Route('/{usuarioId}/leidas', name: 'api_notificaciones_leidas', requirements: ['usuarioId' => '\d+'], methods: ['POST'])]
    public function marcarLeidas(int $usuarioId, Request $request): JsonResponse
    {
        if ($this->usuarios->find($usuarioId) === null) {
            return $this->json(['message' => 'Usuario no encontrado.'], JsonResponse::HTTP_NOT_FOUND);
        }

        $datos = $this->jsonBody($request);
        $tipo = $datos['tipo'] ?? null;

        if ($tipo !== null && (!\is_string($tipo) || !\in_array($tipo, Notificacion::TIPOS, true))) {
            return $this->respuestaErrores(['tipo' => [sprintf('El tipo debe ser uno de: %s.', implode(', ', Notificacion::TIPOS))]]);
        }

        $actualizadas = $this->notificaciones->marcarComoLeidas($usuarioId, \is_string($tipo) ? $tipo : null);

        if ($actualizadas > 0) {
            $this->entityManager->flush();
        }

        return $this->json([
            'message' => 'Notificaciones marcadas como leídas.',
            'actualizadas' => $actualizadas,
            'noLeidas' => $this->notificaciones->countNoLeidas($usuarioId),
        ], JsonResponse::HTTP_OK);
    }

    /**
     * Elimina una notificación del panel.
     */
    #[Route('/{id}', name: 'api_notificaciones_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function destroy(int $id, Request $request): Response
    {
        $notificacion = $this->notificaciones->find($id);

        if ($notificacion === null) {
            return $this->json(['message' => 'Notificación no encontrada.'], JsonResponse::HTTP_NOT_FOUND);
        }

        $usuarioId = $request->query->get('usuario');

        if ($usuarioId !== null && $usuarioId !== '' && ctype_digit((string) $usuarioId)
            && $notificacion->getDestinatario()?->getId() !== (int) $usuarioId) {
            return $this->json(['message' => 'La notificación no pertenece a este usuario.'], JsonResponse::HTTP_FORBIDDEN);
        }

        $this->entityManager->remove($notificacion);
        $this->entityManager->flush();

        return new Response('', Response::HTTP_NO_CONTENT);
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

    /**
     * @param array<string, string[]> $errores
     */
    private function resolverUsuario(mixed $valor, string $campo, array &$errores): ?Usuarios
    {
        if ($valor === null || $valor === '') {
            $errores[$campo][] = 'El destinatario de la notificación es obligatorio.';
            return null;
        }

        if (!\is_int($valor) && !(\is_string($valor) && ctype_digit($valor))) {
            $errores[$campo][] = 'El identificador del destinatario no es válido.';
            return null;
        }

        $usuario = $this->usuarios->find((int) $valor);

        if ($usuario === null) {
            $errores[$campo][] = 'El usuario destinatario indicado no existe.';
        }

        return $usuario;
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
    private function notificacionToArray(Notificacion $notificacion): array
    {
        return [
            'id' => $notificacion->getId(),
            'destinatario' => $notificacion->getDestinatario()?->getId(),
            'tipo' => $notificacion->getTipo(),
            'titulo' => $notificacion->getTitulo(),
            'mensaje' => $notificacion->getMensaje(),
            'leida' => $notificacion->isLeida(),
            'referencia' => $notificacion->getReferencia(),
            'fechaCreacion' => $notificacion->getFechaCreacion()?->format(\DATE_ATOM),
        ];
    }
}
