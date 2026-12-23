<?php

declare(strict_types=1);

namespace TheFrosty\WpComposer;

use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\OutputInterface;
use TheFrosty\WpComposer\Contracts\Commands;
use function array_fill_keys;
use function array_intersect;
use function explode;
use function preg_split;
use function sanitize_text_field;
use function sprintf;
use function str_replace;
use const PREG_SPLIT_NO_EMPTY;

/**
 * Trait ComposerCommands
 * @package TheFrosty\WpComposer
 */
trait ComposerCommands
{

    public function install(string $flags): OutputInterface
    {
        return $this->runCommand(__FUNCTION__, $flags, [Commands::ARG_NO_DEV]);
    }

    public function update(string $flags): OutputInterface
    {
        return $this->runCommand(__FUNCTION__, $flags, [Commands::ARG_NO_DEV]);
    }

    public function require(string $args, string $flags): OutputInterface
    {
        return $this->runPackageCommand(__FUNCTION__, 'packages', $args, $flags);
    }

    public function remove(string $args, string $flags): OutputInterface
    {
        return $this->runPackageCommand(__FUNCTION__, 'packages', $args, $flags);
    }

    public function search(string $args, string $flags): OutputInterface
    {
        return $this->runPackageCommand(__FUNCTION__, 'tokens', $args, $flags);
    }

    public function diagnose(): OutputInterface
    {
        $output = new BufferedOutput();
        $this->getComposer()->run(
            new ArrayInput(['command' => __FUNCTION__, Commands::ARG_NO_ANSI => true]),
            $output
        );
        return $output;
    }

    public function version(): OutputInterface
    {
        $output = new BufferedOutput();
        $output->writeln(sprintf('WpComposer version %s', esc_attr(WpComposer::VERSION)));
        $this->getComposer()->run(
            new ArrayInput([Commands::ARG_VERSION => true, Commands::ARG_NO_ANSI => true]),
            $output
        );
        return $output;
    }

    protected function getComposer(): WpComposer
    {
        return $this->composer;
    }

    /**
     * Turn the comma separated flags of the form into Composer options.
     * @param string $flags
     * @param string[] $allowed Any other flag is ignored.
     * @return array<string, bool>
     */
    protected function getFlags(string $flags, array $allowed): array
    {
        return array_fill_keys(array_intersect(explode(',', $flags), $allowed), true);
    }

    /**
     * Run a Composer command and return its output.
     * @param string $command
     * @param string $flags
     * @param string[] $allowed The flags this command supports, on top of the ones they all share.
     * @param array<string, string[]> $arguments
     * @return OutputInterface
     */
    private function runCommand(
        string $command,
        string $flags,
        array $allowed = [],
        array $arguments = []
    ): OutputInterface {
        $output = new BufferedOutput();
        // Nobody can answer a question here, so never ask one.
        $options = [Commands::ARG_NO_ANSI => true, Commands::ARG_NO_INTERACTION => true];
        if ($command !== 'search') {
            $allowed[] = Commands::ARG_OPTIMIZE_AUTOLOADER;
        }

        $this->getComposer()->run(
            new ArrayInput(['command' => $command, ...$arguments, ...$options, ...$this->getFlags($flags, $allowed)]),
            $output
        );

        return $output;
    }

    /**
     * Run a Composer command that needs at least one package or search term.
     * @param string $command
     * @param string $argument The name of the command's argument.
     * @param string $args Space separated values.
     * @param string $flags
     * @return OutputInterface
     */
    private function runPackageCommand(string $command, string $argument, string $args, string $flags): OutputInterface
    {
        $values = preg_split('/\s+/', sanitize_text_field($args), -1, PREG_SPLIT_NO_EMPTY);
        if (!$values) {
            $output = new BufferedOutput();
            $output->writeln('Error: Missing required argument');

            return $output;
        }

        $allowed = [Commands::ARG_ONLY_NAME, Commands::ARG_ONLY_VENDOR];
        if ($command !== 'search') {
            // These two name the option differently.
            $allowed = [Commands::ARG_UPDATE_NO_DEV];
            $flags = str_replace(Commands::ARG_NO_DEV, Commands::ARG_UPDATE_NO_DEV, $flags);
        }

        return $this->runCommand($command, $flags, $allowed, [$argument => $values]);
    }
}
