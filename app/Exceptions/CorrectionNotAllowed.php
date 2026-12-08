<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * A correction was about to be recorded that would make the public log of what
 * we got wrong less true than no entry at all.
 *
 * The corrections page tells a reader that every correction carries the old
 * wording, the new wording and the date, and that the log lists them. Each of
 * those sentences is a claim, so each owes a guard — docs/ENGINEERING.md §5,
 * "What the site claims about itself".
 */
class CorrectionNotAllowed extends RuntimeException
{
    public static function notPublished(): self
    {
        return new self(
            __('لا تُسجَّل التصحيحات إلا على مادة منشورة. المادة غير المنشورة تُحرَّر، ولا يراها قارئ بعد.')
        );
    }

    public static function missingWording(): self
    {
        return new self(
            __('التصحيح يحتاج ما كان مكتوبًا وما صار مكتوبًا. السجل الذي لا يذكر النصّين لا يفيد قارئًا.')
        );
    }

    public static function nothingChanged(): self
    {
        return new self(
            __('النصّان متطابقان — لا تصحيح هنا.')
        );
    }
}
