<?php

declare(strict_types=1);

namespace VastAiClient\Command;

use VastAiClient\Application;
use VastAiClient\Console\ArgvInput;
use VastAiClient\Console\Output;

interface CommandInterface
{
    public function name(): string;

    public function description(): string;

    public function execute(ArgvInput $input, Output $output, Application $application): int;
}
