<?php

function lms_note(string $explain, string $concepts, string $steps, string $lang, string $code, string $mistake, string $practice): string
{
    $code = rtrim($code);

    return <<<MD
## Explanation

{$explain}

## Important concepts

{$concepts}

## Step by step

{$steps}

## Example

```{$lang}
{$code}
```

## Common mistakes

{$mistake}

## Best practice

{$practice}
MD;
}
