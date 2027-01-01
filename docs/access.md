# Parki Run access and rollout

Previously the application had one signed-in account type for both play and administration. This release separates those responsibilities. All accounts remain participants and registration stays closed.

| Operation | Guest | Player | Designated administrator |
| --- | --- | --- | --- |
| Read public standings and game information | Yes | Yes | Yes |
| Register publicly | No | No | No |
| Manage own profile, password and account settings | No | Yes | Yes |
| Create, edit and delete own runs | No | Yes | Yes |
| Set and update own seasonal goals | No | Yes | Yes |
| Use the CMS to list, create, edit or delete users, goals and runs, including bulk deletion | No | No | Yes |
| Modify another player's records | No | No | Yes |
| Assign CMS privileges through web forms | No | No | No |

The CMS login is public. Protected pages and subsequent Livewire requests require panel authorization. Resource checks also require panel access before applying model policies. Dashboard writes use the signed-in user's relationships and policies. Public season statistics and game rules are unchanged.

## First deployment

1. Obtain release and schema approval. Privately verify the intended operator's existing account ID and control of that account. Confirm trusted console access and a recovery operator. If either identity or console access is uncertain, defer deployment or accept a documented period with no CMS access.
2. Back up the database. Rehearse on a disposable copy with synthetic accounts. Review pending migrations before applying the approved migration through the normal release procedure. It adds a non-null boolean users.is_admin defaulting to false. No player is automatically selected. Existing and new accounts start without CMS access.
3. While switching releases, keep the old application out of service during the cutover. From the new release on a trusted interactive console, run `php artisan parki:admin <verified-user-id> grant`. Confirm the environment and ID privately. Never infer authority from signup order or a public display name. If interactive access is unavailable, arrange a supervised console session with the authorized operator.
4. Verify the administrator can open the CMS and an ordinary player can use the dashboard but cannot enter the CMS. Confirm standings and own-record changes still work before resuming service. Keep a private audit record of grants and revocations.
5. Use `php artisan parki:admin <verified-user-id> revoke` to remove access. Verify a replacement before revoking or deleting the last administrator. The console remains available for recovery even when no administrator exists.

Rolling back the column removes all designations. Prefer retaining the additive column and fixing forward. An earlier release lacks the new access boundary, so keep CMS access unavailable if reverting the application until the boundary is restored.
