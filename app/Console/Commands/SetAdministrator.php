<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class SetAdministrator extends Command
{
    protected $signature = 'parki:admin {userId} {action : grant or revoke}
        {--confirm-id= : Repeat the exact existing user ID for noninteractive use}
        {--confirm-environment= : Confirm the current Laravel environment for noninteractive use}';

    protected $description = 'Change CMS access for one independently verified existing player';

    public function handle(): int
    {
        $id = $this->argument('userId');
        $action = $this->argument('action');

        if (! ctype_digit($id) || str_starts_with($id, '0') || ! in_array($action, ['grant', 'revoke'], true)) {
            $this->error('Expected a numeric user ID and grant or revoke.');

            return self::FAILURE;
        }

        $environment = app()->environment();
        $interactive = $this->input->isInteractive();
        $confirmationId = $this->option('confirm-id');
        $confirmationEnvironment = $this->option('confirm-environment');

        // An environment override cannot serve as independent confirmation.
        if ($this->option('env') !== null || ! is_string($environment) || trim($environment) === '') {
            $this->error('Use the current application environment without overrides.');

            return self::FAILURE;
        }

        if ($interactive ? ($confirmationId !== null || $confirmationEnvironment !== null)
            : ($confirmationId !== $id || $confirmationEnvironment !== $environment)) {
            $this->error('Use both exact confirmations with --no-interaction, or neither with an interactive prompt.');

            return self::FAILURE;
        }

        $user = User::find($id);

        if (! $user || (string) $user->getKey() !== $id) {
            $this->error('Expected an existing user ID.');

            return self::FAILURE;
        }

        if ($interactive && ! $this->confirm("Confirm {$action} for verified user #{$user->id} in {$environment}?")) {
            return self::FAILURE;
        }

        $user->is_admin = $action === 'grant';
        $user->saveOrFail();

        return self::SUCCESS;
    }
}
