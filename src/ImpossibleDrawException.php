<?php

declare(strict_types=1);

namespace SecretSanta;

use RuntimeException;

/**
 * Lançada quando nenhuma atribuição respeita todas as restrições.
 * É um resultado legítimo do sorteio, não um erro de programação:
 * quem chama decide se relaxa uma restrição ou muda a lista.
 */
final class ImpossibleDrawException extends RuntimeException
{
}
