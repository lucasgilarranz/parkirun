<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class SetAdministrator extends Command
{
    protected $signature = 'parki:admin {userId} {action : grant or revoke}';

    protected $description = 'Change CMS access for one independently verified existing player';

    public function handle(): int
    {
        $id = $this->argument('userId');
        $action = $this->argument('action');

        if (! ctype_digit($id) || ! in_array($action, ['grant', 'revoke'], true)) {
            $this->error('Expected a numeric user ID and grant or revoke.');

            return self::FAILURE;
        }

        $user = User::findOrFail($id);

        if (! $this->input->isInteractive() || ! $this->confirm("Confirm {$action} for verified user #{$user->id} in ".app()->environment().'?')) {
            return self::FAILURE;
        }

        $user->is_admin = $action === 'grant';
        $user->saveOrFail();

        return self::SUCCESS;
    }
}
