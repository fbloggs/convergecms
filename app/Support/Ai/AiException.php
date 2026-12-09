<?php

namespace App\Support\Ai;

use RuntimeException;

/** An AI request failed; the message is safe to show to the editor. */
class AiException extends RuntimeException {}
