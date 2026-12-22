<?php

declare(strict_types=1);

namespace SecretSanta\Tests;

use SecretSanta\ImpossibleDrawException;
use SecretSanta\SecretSantaDraw;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class SecretSantaDrawTest extends TestCase
{
    /** Fonte determinística para o teste não depender de sorte. */
    private function seededDraw(int $seed = 42): SecretSantaDraw
    {
        $state = $seed;

        return new SecretSantaDraw(
            static function (int $min, int $max) use (&$state): int {
                // LCG simples, só para o teste ser reproduzível.
                $state = ($state * 1103515245 + 12345) % 2147483648;

                return $min + ($state % ($max - $min + 1));
            }
        );
    }

    public function testNinguemTiraASiMesmoETodosSaoTirados(): void
    {
        $participants = ['Ana', 'Bruno', 'Carla', 'Diego', 'Elisa', 'Fabio'];
        $draw = $this->seededDraw()->draw($participants);

        self::assertSame($participants, array_keys($draw));
        self::assertEqualsCanonicalizing($participants, array_values($draw));
        foreach ($draw as $giver => $receiver) {
            self::assertNotSame($giver, $receiver);
        }
    }

    public function testCasaisNaoSeTiram(): void
    {
        $participants = ['Ana', 'Bruno', 'Carla', 'Diego', 'Elisa', 'Fabio'];
        $couples = [['Ana', 'Bruno'], ['Carla', 'Diego']];

        // Várias sementes: a restrição vale em qualquer sorteio.
        for ($seed = 1; $seed <= 30; $seed++) {
            $draw = $this->seededDraw($seed)->draw($participants, $couples);
            foreach ($couples as [$a, $b]) {
                self::assertNotSame($b, $draw[$a]);
                self::assertNotSame($a, $draw[$b]);
            }
        }
    }

    public function testSorteioImpossivelEhDetectado(): void
    {
        // Ana não pode tirar Bruno nem Carla: só sobra ela mesma.
        $this->expectException(ImpossibleDrawException::class);
        $this->seededDraw()->draw(
            ['Ana', 'Bruno', 'Carla'],
            [['Ana', 'Bruno'], ['Ana', 'Carla']]
        );
    }

    public function testEntradaInvalidaEhRejeitada(): void
    {
        $draw = $this->seededDraw();

        try {
            $draw->draw(['Ana', 'Ana', 'Bruno']);
            self::fail('duplicado deveria falhar');
        } catch (InvalidArgumentException) {
            self::addToAssertionCount(1);
        }

        try {
            $draw->draw(['Ana', 'Bruno']);
            self::fail('menos de 3 deveria falhar');
        } catch (InvalidArgumentException) {
            self::addToAssertionCount(1);
        }

        try {
            $draw->draw(['Ana', 'Bruno', 'Carla'], [['Ana', 'Zeca']]);
            self::fail('exclusão de quem não participa deveria falhar');
        } catch (InvalidArgumentException) {
            self::addToAssertionCount(1);
        }
    }

    public function testMensagemSigilosaSoMostraOProprioPar(): void
    {
        $participants = ['Ana', 'Bruno', 'Carla', 'Diego'];
        $secretSanta = $this->seededDraw(7);
        $draw = $secretSanta->draw($participants);
        $messages = $secretSanta->sealedMessages($draw);

        self::assertSame($participants, array_keys($messages));
        foreach ($messages as $giver => $message) {
            self::assertStringContainsString($draw[$giver], $message);
            foreach ($participants as $other) {
                if ($other !== $giver && $other !== $draw[$giver]) {
                    self::assertStringNotContainsString($other, $message);
                }
            }
        }
    }
}
