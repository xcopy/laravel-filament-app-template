<?php

namespace Filament\Tables {
    /**
     * @method static timestampColumns()
     * @method static userstampColumns()
     * @method static stickableColumns(bool $condition = true)
     * @method static stickyManagerTriggerAction(?\Closure $callback)
     */
    class Table {}
}

namespace Filament\Tables\Columns {
    /**
     * @method static sticky(string $side = 'left')
     */
    class Column {}
}

namespace Carbon {
    /**
     * @method string default(string $format = 'd M, Y')
     */
    class Carbon {}

    /**
     * @method string default(string $format = 'd M, Y')
     */
    class CarbonImmutable {}
}
