<?php

/**
 * .--.  .--.  .--. .---.
 * |   ):    ::    :  |
 * |--' |    ||    |  |
 * |  \ :    ;:    ;  |
 * '   ` `--'  `--'   '
 *       by Valres.
 *
 * FRA:
 * Ce code source est la propriété exclusive de Valres.
 * Toute utilisation, reproduction, modification ou distribution de ce code
 * sans autorisation écrite explicite est strictement interdite.
 *
 * ENG:
 * This source code is the exclusive property of Valres.
 * Any use, reproduction, modification, or distribution of this code
 * without explicit written authorization is strictly prohibited.
 */

declare(strict_types=1);

use pocketmine\inventory\CreativeInventory;
use pocketmine\inventory\CreativeInventoryEntry;
use pocketmine\item\Item;

final class CreativeInventoryUtils {
    private function __construct(){}

    /** @throws ReflectionException */
    public static function replaceKeepingPosition(Item $oldItem, Item $newItem): bool {
        $ci = CreativeInventory::getInstance();
        $index = $ci->getItemIndex($oldItem);
        if ($index === -1) {
            return false;
        }

        $oldEntry = $ci->getAllEntries()[$index] ?? null;
        if (!$oldEntry instanceof CreativeInventoryEntry) {
            return false;
        }

        $newEntry = new CreativeInventoryEntry(clone $newItem, $oldEntry->getCategory(), $oldEntry->getGroup());

        $ref = new ReflectionObject($ci);

        $prop = $ref->getProperty("creative");
        $prop->setAccessible(true);

        /** @var array<int, CreativeInventoryEntry> $arr */
        $arr = $prop->getValue($ci);
        $arr[$index] = $newEntry;
        $prop->setValue($ci, $arr);

        $method = $ref->getMethod("onContentChange");
        $method->setAccessible(true);
        $method->invoke($ci);

        return true;
    }

    /** @throws ReflectionException */
    public static function replaceFirstByTypeIdKeepingPosition(int $typeId, Item $newItem) : bool{
        $ci = CreativeInventory::getInstance();
        $entries = $ci->getAllEntries();

        foreach ($entries as $i => $entry) {
            $it = $entry->getItem();
            if ($it->getTypeId() === $typeId) {
                $newEntry = new CreativeInventoryEntry(clone $newItem, $entry->getCategory(), $entry->getGroup());

                $ref = new ReflectionObject($ci);
                $prop = $ref->getProperty("creative");
                $prop->setAccessible(true);

                /** @var array<int, CreativeInventoryEntry> $arr */
                $arr = $prop->getValue($ci);
                $arr[$i] = $newEntry;
                $prop->setValue($ci, $arr);

                $method = $ref->getMethod("onContentChange");
                $method->setAccessible(true);
                $method->invoke($ci);

                return true;
            }
        }

        return false;
    }
}