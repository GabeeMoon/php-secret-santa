# Amigo secreto com restrições em PHP

Sorteio de amigo secreto em PHP 8, sem biblioteca externa, em que ninguém
tira a si mesmo e pares excluídos (casais, por exemplo) não se tiram.

## Como funciona

- O problema é um *derangement* com restrições. A busca é exaustiva com
  ordem aleatória (Fisher-Yates com `random_int()`), então sorteio
  impossível é **detectado** e vira `ImpossibleDrawException` — não loop
  infinito de "embaralha de novo e torce".
- `rand()`/`mt_rand()` são previsíveis; para sorteio, a fonte é
  `random_int()`, que vem do sistema operacional.
- Entrada é validada: nome vazio, duplicado, menos de 3 participantes e
  exclusão de quem não participa são rejeitados antes do sorteio.
- `sealedMessages()` devolve uma mensagem por participante contendo só o
  próprio par. O sorteio inteiro nunca precisa circular.

```php
$secretSanta = new SecretSantaDraw();
$draw = $secretSanta->draw(
    ['Ana', 'Bruno', 'Carla', 'Diego', 'Elisa', 'Fabio'],
    [['Ana', 'Bruno'], ['Carla', 'Diego']] // casais não se tiram
);
$messages = $secretSanta->sealedMessages($draw); // uma por pessoa, só o par dela
```

## Rodando

```bash
composer install
php demo.php
vendor/bin/phpunit
```

Requer PHP >= 8.2.
