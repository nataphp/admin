<?php
/**
 * PlatformAdmin plugin (NataPHP).
 *
 * @package PlatformAdmin
 */

namespace PlatformAdmin\Support;

use RuntimeException;

/**
 * A support access refused (not an operator, the operator's own tenant, a
 * suspended tenant, no authorization, an unknown duration). The message is
 * for the person. An app that shows these on a form field throws its own
 * exception instead, from SupportAccess::_refuse().
 */
class SupportAccessException extends RuntimeException {
}
