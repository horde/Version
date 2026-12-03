<?php

declare(strict_types=1);

namespace Horde\Version;

/**
 * Edit standalone development alternatives without widening released ranges.
 * This version constraint editor is an MVP only. Many valid expressions are not yet supported.
 * A fully capable version constraint editor should probably get a new class name.
 */
class DevelopmentAlternatives
{
    public function rewrite(string $constraint, ?string $branch = null): string
    {
        if ($branch !== null && !preg_match('/^[A-Za-z0-9_][A-Za-z0-9_.\\/-]*$/D', $branch)) {
            throw new InvalidVersionException('Invalid development branch: ' . $branch);
        }
        // Grouped development expressions need a full Composer AST.
        if (strpbrk($constraint, '()') !== false) {
            throw new InvalidVersionException('Grouped constraints cannot be safely rewritten: ' . $constraint);
        }
        $parts = preg_split('/\\s*\\|\\|?\\s*/', trim($constraint));
        $released = [];
        foreach ($parts as $part) {
            if ($part === '') {
                throw new InvalidVersionException('Empty constraint alternative: ' . $constraint);
            }
            if (preg_match('/^(?:dev-[^\\s,|]+|[0-9xX*]+(?:\\.[0-9xX*]+)*-dev)(?:\\s+as\\s+[^\\s]+)?$/iD', $part)) {
                continue;
            }
            if (preg_match('/dev-|\\bdev\\b|\\s+as\\s+/i', $part)) {
                throw new InvalidVersionException('Development constraint cannot be safely rewritten: ' . $part);
            }
            $released[] = $part;
        }
        if ($branch !== null) {
            $released[] = 'dev-' . $branch;
        }
        if (!$released) {
            throw new InvalidVersionException('No released alternative remains: ' . $constraint);
        }
        return implode(' || ', array_unique($released));
    }
}
