<?php

namespace App\Services\Character;

use App\Models\User;
use App\Support\CharacterGear;
use Illuminate\Support\Facades\DB;

class EquipmentShopService
{
    /**
     * @return array{ok: bool, message: string}
     */
    public function buy(User $user, string $itemId): array
    {
        $item = CharacterGear::itemById($itemId);
        if ($item === null) {
            return ['ok' => false, 'message' => 'Άγνωστο αντικείμενο.'];
        }

        return DB::transaction(function () use ($user, $item, $itemId): array {
            /** @var User $u */
            $u = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $config = is_array($u->character_config) ? $u->character_config : [];
            $gear = CharacterGear::normalize($config);

            if (in_array($itemId, $gear['owned'], true)) {
                return ['ok' => false, 'message' => 'Το έχεις ήδη αγοράσει.'];
            }

            $price = (int) ($item['price'] ?? 0);
            $wallet = (int) $u->wallet_coins;
            if ($wallet < $price) {
                return ['ok' => false, 'message' => 'Δεν έχεις αρκετά νομίσματα (χρειάζεσαι '.$price.').'];
            }

            $gear['owned'][] = $itemId;
            $config = $this->mergeGearIntoConfig($config, $gear);

            $u->forceFill([
                'wallet_coins' => $wallet - $price,
                'character_config' => $config,
            ])->save();

            return ['ok' => true, 'message' => 'Αγόρασες: '.$item['name'].'.'];
        });
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function equip(User $user, string $slot, ?string $itemId): array
    {
        if (! in_array($slot, ['weapon', 'armor', 'head'], true)) {
            return ['ok' => false, 'message' => 'Άκυρο slot.'];
        }

        return DB::transaction(function () use ($user, $slot, $itemId): array {
            /** @var User $u */
            $u = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $config = is_array($u->character_config) ? $u->character_config : [];
            $gear = CharacterGear::normalize($config);

            if ($itemId === null || $itemId === '' || $itemId === 'none') {
                $gear['equipped'][$slot] = null;
                $u->forceFill([
                    'character_config' => $this->mergeGearIntoConfig($config, $gear),
                ])->save();

                return ['ok' => true, 'message' => 'Αφαίρεσες τον εξοπλισμό από τη θέση.'];
            }

            if (! in_array($itemId, $gear['owned'], true)) {
                return ['ok' => false, 'message' => 'Δεν σου ανήκει αυτό το αντικείμενο.'];
            }

            $item = CharacterGear::itemById($itemId);
            if ($item === null || ($item['slot'] ?? '') !== $slot) {
                return ['ok' => false, 'message' => 'Λάθος θέση για αυτό το αντικείμενο.'];
            }

            $gear['equipped'][$slot] = $itemId;
            $u->forceFill([
                'character_config' => $this->mergeGearIntoConfig($config, $gear),
            ])->save();

            return ['ok' => true, 'message' => 'Εξοπλίστηκες: '.$item['name'].'.'];
        });
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array{owned: list<string>, equipped: array{weapon: ?string, armor: ?string, head: ?string}}  $gear
     * @return array<string, mixed>
     */
    private function mergeGearIntoConfig(array $config, array $gear): array
    {
        $config['owned_items'] = $gear['owned'];
        $config['equipped'] = $gear['equipped'];

        return $config;
    }
}
