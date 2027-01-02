# Parki Run access and rollout

Previously the application had one signed-in account type for both play and administration. This release separates those responsibilities. All accounts remain participants and registration stays closed.

| Operation | Guest | Player | Designated administrator |
| --- | --- | --- | --- |
| Read public standings and game information | Yes | Yes | Yes |
| Register publicly | No | No | No |
| Manage own profile, password and account settings | No | Yes | Yes |
| Create own runs, edit or delete current-season entries and read past runs on the dashboard | No | Yes | Yes |
| Set and update own seasonal goals | No | Yes | Yes |
| Use the CMS to list, create, edit or delete users, goals and runs, including bulk deletion | No | No | Yes |
| Modify another player's records | No | No | Yes |
| Assign CMS privileges through web forms | No | No | No |

The CMS login is public. Protected pages and subsequent Livewire requests require panel authorization. Resource checks also require panel access before applying model policies. Dashboard writes use the signed-in user's relationships and policies. Public season statistics and game rules are unchanged.

## First deployment and recovery

After a merge, compare the active Laravel Cloud deployment commit with the expected commit on `main`. If they differ, stop. Do not run migrations manually from an outdated release. Reopen any terminal attached to the previous release. Before granting access, run `php artisan migrate:status` and `php artisan help parki:admin` to verify the administrator migration has run and the expected command options are available.

1. Obtain release and migration approval. Privately verify account control. In an authorized private Users view, match the exact existing login to one record and read the numeric ID from its edit page without saving. Alternatively use a trusted, read-only database session with a bound login parameter and return only the ID. Keep the address out of commands, logs, tickets and screenshots. Stop if there is no unique match. Never create a replacement account.
2. Verify the Cloud application, environment, database binding and deployed revision. Run `php artisan env` to check the actual Laravel environment, which may differ from the Cloud label. Check `php artisan migrate:status`. Back up and review pending migrations before applying any approved schema changes. The users.is_admin migration defaults every account to false. If already applied, leave it in place.
3. Plan a controlled cutover with a trusted recovery operator. Keep the old application out of service during the switch. Confirm the new release is active, check `php artisan help parki:admin` and privately recheck the account ID. For first setup, verify there are no existing administrators and serialize provisioning. If only the intended account already has access, skip the grant. Stop and investigate unexpected assignments.
4. Use one of the methods below. Verify privately that exactly the selected ID has is_admin set. Confirm CMS access with a fresh administrator login and confirm a regular player can use the dashboard but cannot enter the CMS. Verify the public standings before resuming service. If verification fails, keep the release gated and use the trusted operator channel for recovery. A missing administrator does not prevent console access.
5. Keep a private audit record. To remove access replace `grant` with `revoke` using the same confirmation requirements. Verify a replacement before revoking or deleting the last administrator.

### Trusted interactive terminal

Run `php artisan parki:admin ID grant` with the verified numeric ID, then check the ID and environment in the confirmation prompt.

### Laravel Cloud Commands

Use the selected environment's Commands interface for a one-time operation. The [Cloud CLI](https://laravel.com/blog/laravel-cloud-cli-deploy-manage-apps-terminal) also supports command submission and monitoring. Do not assume remote stdin or a terminal is available. Commands and results may be retained. Never put this operation into a deploy hook.

Replace ID with the verified positive decimal ID, re-enter it independently in CONFIRMED_ID and replace EXPECTED_ENV with the exact current Laravel environment. The placeholders intentionally fail validation.

```sh
php artisan parki:admin ID grant --no-interaction --confirm-id=CONFIRMED_ID --confirm-environment=EXPECTED_ENV
```

Do not pass an environment override. Check completion and independently verify the result before retrying. The command changes one existing account only. It does not enforce a one-administrator limit or replace the first-setup checks above.

Rolling back the column removes all designations. Prefer retaining the additive column and fixing forward. Releases predating the access boundary require separate CMS restrictions if restored.
