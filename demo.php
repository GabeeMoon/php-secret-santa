<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use SecretSanta\ImpossibleDrawException;
use SecretSanta\SecretSantaDraw;

$participants = ['Ana', 'Bruno', 'Carla', 'Diego', 'Elisa', 'Fabio'];
$couples = [['Ana', 'Bruno'], ['Carla', 'Diego']];

$secretSanta = new SecretSantaDraw();
$draw = $secretSanta->draw($participants, $couples);

// Conferência sem vazar o sorteio: só os vereditos.
$selfDraws = 0;
foreach ($draw as $giver => $receiver) {
    if ($giver === $receiver) {
        $selfDraws++;
    }
}
$coupleDraws = 0;
foreach ($couples as [$a, $b]) {
    if ($draw[$a] === $b || $draw[$b] === $a) {
        $coupleDraws++;
    }
}

printf("participantes:              %d\n", count($participants));
printf("casais que não se tiram:    %d\n", count($couples));
printf("alguém tirou a si mesmo:    %d\n", $selfDraws);
printf("casal se tirando:           %d\n", $coupleDraws);
printf("todos foram tirados 1 vez:  %s\n",
    count(array_unique(array_values($draw))) === count($participants) ? 'sim' : 'não');

// Cada um recebe só a própria mensagem; o sorteio inteiro não circula.
$messages = $secretSanta->sealedMessages($draw);
printf("\nexemplo de mensagem sigilosa (só a da Ana):\n  %s\n", $messages['Ana']);

// Restrição impossível é detectada, não vira loop infinito.
try {
    $secretSanta->draw(['Ana', 'Bruno', 'Carla'], [['Ana', 'Bruno'], ['Ana', 'Carla']]);
    echo "\nsorteio impossível: NÃO detectado (bug)\n";
} catch (ImpossibleDrawException) {
    echo "\nsorteio impossível (Ana barrada de todos): detectado, exceção lançada\n";
}
