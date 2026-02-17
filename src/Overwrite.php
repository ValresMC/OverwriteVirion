<?php

/**
 * .--.  .--.  .--. .---.
 * |   ):    ::    :  |
 * |--' |    ||    |  |
 * |  \ :    ;:    ;  |
 * '   ` `--'  `--'   '
 *       by Valres.
 */

declare(strict_types=1);

use pocketmine\block\Block;
use pocketmine\block\RuntimeBlockStateRegistry;
use pocketmine\data\bedrock\item\SavedItemData;
use pocketmine\inventory\CreativeInventory;
use pocketmine\item\Item;
use pocketmine\item\StringToItemParser;
use pocketmine\world\format\io\GlobalItemDataHandlers;

class Overwrite {
    public function __construct() {}

    public static function overwriteItem(string $typeName, Item $item) : void{
        $typeName = trim($typeName);
        if ($typeName === '') {
            throw new InvalidArgumentException("id cannot be empty");
        }

        StringToItemParser::getInstance()->override($typeName, static fn() => clone $item);

        (function(string $id, Closure $deserializer) : void{
            /** @var array<string, Closure> $this->deserializers */
            $this->deserializers[$id] = $deserializer;
        })->call(GlobalItemDataHandlers::getDeserializer(), $typeName, static fn() => clone $item);

        (function(Item $proto, Closure $serializer) : void{
            /** @var array<int, Closure> $this->itemSerializers */
            $this->itemSerializers[$proto->getTypeId()] = $serializer;
        })->call(GlobalItemDataHandlers::getSerializer(), $item, static fn() => new SavedItemData($typeName));

        $ok = CreativeInventoryUtils::replaceFirstByTypeIdKeepingPosition(
            $item->getTypeId(),
            $item
        );

        if(!$ok){
            CreativeInventory::getInstance()->add(clone $item);
        }
    }

    /** @throws ReflectionException */
    public static function overwriteBlock(Block $oldBlock, Block $newBlock) : void{
        $oldItem = $oldBlock->asItem();
        $newItem = $newBlock->asItem();

        $ok = CreativeInventoryUtils::replaceKeepingPosition($oldItem, $newItem);

        if(!$ok){
            CreativeInventory::getInstance()->add(clone $newItem);
        }

        try {
            RuntimeBlockStateRegistry::getInstance()->register($newBlock);
        } catch(Exception $e) {
            $runtimeBlockStateRegistry = RuntimeBlockStateRegistry::getInstance();

            $typeIndexProperty = new ReflectionProperty($runtimeBlockStateRegistry, "typeIndex");
            $value = $typeIndexProperty->getValue($runtimeBlockStateRegistry);
            $value[$newBlock->getTypeId()] = $newBlock;
            $typeIndexProperty->setValue($runtimeBlockStateRegistry, $value);
        }
    }
}