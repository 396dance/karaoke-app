<?php

namespace App\Doctrine;

use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\AST\Node;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\SqlWalker;
use Doctrine\ORM\Query\TokenType;

/**
 * DQL の SEARCH_TEXT(項目)。検索のときだけ、大文字と小文字、ひらがなとカタカナ、
 * 全角と半角の違いを気にせずに比べる。
 */
class SearchTextFunction extends FunctionNode
{
    private Node|string $value;

    public function parse(Parser $parser): void
    {
        $parser->match(TokenType::T_IDENTIFIER);
        $parser->match(TokenType::T_OPEN_PARENTHESIS);
        $this->value = $parser->StringPrimary();
        $parser->match(TokenType::T_CLOSE_PARENTHESIS);
    }

    public function getSql(SqlWalker $sqlWalker): string
    {
        return '('.$sqlWalker->walkStringPrimary($this->value).' COLLATE utf8mb4_0900_as_ci)';
    }
}
