<?php

declare(strict_types=1);

namespace SecretSanta;

use Closure;
use InvalidArgumentException;

/**
 * Sorteio de amigo secreto com restrições.
 *
 * O problema é um derangement com restrições extras: cada participante
 * tira exatamente um outro, ninguém tira a si mesmo e pares excluídos
 * (casais, por exemplo) não se tiram.
 *
 * Em vez de embaralhar e torcer, a busca é exaustiva com ordem aleatória:
 * a ordem dos participantes e dos candidatos é embaralhada com
 * Fisher-Yates usando random_int() (aleatoriedade do sistema operacional,
 * não rand()/mt_rand(), que são previsíveis). Se nenhuma atribuição
 * respeita as restrições, a busca prova isso e lança
 * ImpossibleDrawException — em vez de girar em loop para sempre.
 */
final class SecretSantaDraw
{
    /** @var Closure(int, int): int */
    private Closure $randomInt;

    /**
     * @param null|callable(int, int): int $randomInt fonte de aleatoriedade
     *        injetável para teste; por padrão, random_int()
     */
    public function __construct(?callable $randomInt = null)
    {
        $this->randomInt = $randomInt !== null
            ? Closure::fromCallable($randomInt)
            : static fn (int $min, int $max): int => random_int($min, $max);
    }

    /**
     * @param list<string>              $participants nomes únicos, sem vazio
     * @param list<array{0: string, 1: string}> $exclusions pares que não
     *        podem se tirar (a exclusão vale nos dois sentidos)
     *
     * @return array<string, string> quem tira => quem foi tirado
     *
     * @throws InvalidArgumentException entrada inválida
     * @throws ImpossibleDrawException  nenhuma atribuição válida existe
     */
    public function draw(array $participants, array $exclusions = []): array
    {
        $participants = $this->validateParticipants($participants);
        $forbidden = $this->validateExclusions($participants, $exclusions);

        // Ordem de tentativa aleatória: quem é resolvido primeiro e em
        // que ordem os candidatos são testados muda a cada sorteio.
        $givers = $this->shuffled($participants);

        $assignment = [];
        $taken = [];

        if (!$this->search($givers, 0, $participants, $forbidden, $assignment, $taken)) {
            throw new ImpossibleDrawException(
                'Nenhuma atribuição respeita as restrições informadas.'
            );
        }

        // Devolve na ordem original da lista, não na ordem da busca.
        $result = [];
        foreach ($participants as $participant) {
            $result[$participant] = $assignment[$participant];
        }

        return $result;
    }

    /**
     * Mensagem sigilosa por participante: cada um recebe somente o
     * próprio par. O sorteio inteiro nunca precisa circular — quem
     * organiza não vira o único ponto de vazamento.
     *
     * @param array<string, string> $draw resultado de draw()
     *
     * @return array<string, string> participante => mensagem só dele
     */
    public function sealedMessages(array $draw): array
    {
        $messages = [];
        foreach ($draw as $giver => $receiver) {
            $messages[$giver] = sprintf(
                'Amigo secreto: você tirou %s. Não conta para ninguém.',
                $receiver
            );
        }

        return $messages;
    }

    /**
     * Busca com backtracking: tenta candidatos em ordem embaralhada e
     * desfaz a escolha quando o caminho não fecha. Como explora todas
     * as possibilidades, retornar false significa "impossível", não
     * "não achei desta vez".
     *
     * @param list<string>                 $givers
     * @param list<string>                 $participants
     * @param array<string, array<string, true>> $forbidden
     * @param array<string, string>        $assignment
     * @param array<string, true>          $taken
     */
    private function search(
        array $givers,
        int $index,
        array $participants,
        array $forbidden,
        array &$assignment,
        array &$taken
    ): bool {
        if ($index === count($givers)) {
            return true;
        }

        $giver = $givers[$index];

        foreach ($this->shuffled($participants) as $candidate) {
            if ($candidate === $giver
                || isset($taken[$candidate])
                || isset($forbidden[$giver][$candidate])
            ) {
                continue;
            }

            $assignment[$giver] = $candidate;
            $taken[$candidate] = true;

            if ($this->search($givers, $index + 1, $participants, $forbidden, $assignment, $taken)) {
                return true;
            }

            unset($assignment[$giver], $taken[$candidate]);
        }

        return false;
    }

    /**
     * Fisher-Yates: cada permutação tem a mesma probabilidade quando a
     * fonte é uniforme. Embaralhar com sort() e comparador aleatório,
     * ou com rand(), enviesa o resultado.
     *
     * @param list<string> $items
     *
     * @return list<string>
     */
    private function shuffled(array $items): array
    {
        for ($i = count($items) - 1; $i > 0; $i--) {
            $j = ($this->randomInt)(0, $i);
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }

        return $items;
    }

    /**
     * @param list<string> $participants
     *
     * @return list<string>
     */
    private function validateParticipants(array $participants): array
    {
        $clean = [];
        foreach ($participants as $participant) {
            $name = trim($participant);
            if ($name === '') {
                throw new InvalidArgumentException('Participante com nome vazio.');
            }
            if (in_array($name, $clean, true)) {
                throw new InvalidArgumentException(
                    sprintf('Participante duplicado: %s.', $name)
                );
            }
            $clean[] = $name;
        }

        if (count($clean) < 3) {
            throw new InvalidArgumentException(
                'Amigo secreto precisa de pelo menos 3 participantes.'
            );
        }

        return $clean;
    }

    /**
     * @param list<string>                      $participants
     * @param list<array{0: string, 1: string}> $exclusions
     *
     * @return array<string, array<string, true>>
     */
    private function validateExclusions(array $participants, array $exclusions): array
    {
        $forbidden = [];
        foreach ($exclusions as $pair) {
            [$a, $b] = [trim($pair[0]), trim($pair[1])];

            foreach ([$a, $b] as $name) {
                if (!in_array($name, $participants, true)) {
                    throw new InvalidArgumentException(
                        sprintf('Exclusão cita quem não participa: %s.', $name)
                    );
                }
            }
            if ($a === $b) {
                throw new InvalidArgumentException(
                    'Exclusão de uma pessoa com ela mesma não faz sentido: '
                    . 'ninguém já pode tirar a si mesmo.'
                );
            }

            // Casal não se tira em nenhum dos sentidos.
            $forbidden[$a][$b] = true;
            $forbidden[$b][$a] = true;
        }

        return $forbidden;
    }
}
