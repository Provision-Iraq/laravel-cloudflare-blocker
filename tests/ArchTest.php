<?php

declare(strict_types=1);

arch()->preset()->php();

arch()->preset()->security();

arch('the package source declares strict types')
    ->expect('ProvisionIraq\CloudflareBlocker')
    ->toUseStrictTypes();

arch('the environment is only read in the config file')
    ->expect('env')
    ->not->toBeUsed();
