<?php

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

$rules = [
    'array_syntax'            => [
        'syntax' => 'short',
    ],
    'align_multiline_comment' => [
        'comment_type' => 'phpdocs_only',
    ],
    'binary_operator_spaces'  => [
        'operators'    => [
            '=>' => 'align',
        ],
    ],
    'blank_line_after_namespace'   => true,
    'blank_line_after_opening_tag' => true,
    'blank_line_before_statement'  => [
        'statements' => [
            'case',
            'continue',
            'declare',
            'default',
            'do',
            'exit',
            'for',
            'foreach',
            'goto',
            'if',
            'return',
            'switch',
            'throw',
            'try',
            'while',
            'yield',
        ],
    ],
    'braces_position'              => ['allow_single_line_empty_anonymous_classes' => false],
    'cast_spaces'                  => true,
    'class_definition'             => true,
    'concat_space'                 => [
        'spacing' => 'one',
    ],
    'control_structure_braces'                => true,
    'control_structure_continuation_position' => true,
    'declare_equal_normalize' => true,
    'declare_parentheses'     => true,
    'elseif'                  => true,
    'encoding'                => true,
    'full_opening_tag'        => true,
    'function_declaration'    => true,
    'heredoc_to_nowdoc'       => true,
    'include'                 => true,
    'increment_style'         => [
        'style' => 'post',
    ],
    'indentation_type'                   => true,
    'line_ending'                        => true,
    'lowercase_cast'                     => true,
    'constant_case'                      => [
        'case' => 'lower',
    ],
    'lowercase_keywords'                 => true,
    'magic_constant_casing'              => true,
    'method_argument_space'              => true,
    'multiline_comment_opening_closing'  => true,
    'native_function_casing'             => true,
    'new_with_parentheses'               => true,
    'no_alias_functions'                 => true,
    'no_blank_lines_after_class_opening' => true,
    'no_blank_lines_after_phpdoc'        => true,
    'no_closing_tag'                     => true,
    'no_empty_phpdoc'                    => true,
    'no_empty_statement'                 => true,
    'no_extra_blank_lines'               => ['tokens' => ['curly_brace_block']],
    'no_leading_import_slash'            => true,
    'no_leading_namespace_whitespace'    => true,
    'no_mixed_echo_print'                => [
        'use' => 'echo',
    ],
    'no_multiline_whitespace_around_double_arrow' => true,
    'no_multiple_statements_per_line'             => true,
    'multiline_whitespace_before_semicolons'      => [
        'strategy' => 'no_multi_line',
    ],
    'no_short_bool_cast'                          => true,
    'no_singleline_whitespace_before_semicolons'  => true,
    'no_spaces_after_function_name'               => true,
    'no_spaces_around_offset'                     => true,
    'no_trailing_comma_in_singleline'              => ['elements' => ['array', 'array_destructuring']],
    'no_trailing_whitespace'                      => true,
    'no_trailing_whitespace_in_comment'           => true,
    'no_unneeded_control_parentheses'             => true,
    'no_unreachable_default_argument_value'       => true,
    'no_unused_imports'                           => true,
    'no_useless_return'                           => true,
    'no_whitespace_before_comma_in_array'         => true,
    'no_whitespace_in_blank_line'                 => true,
    'normalize_index_brace'                       => true,
    'not_operator_with_successor_space'           => true,
    'object_operator_without_whitespace'          => true,
    'ordered_imports'                             => true,
    'phpdoc_align'                                => true,
    'phpdoc_indent'                               => true,
    'phpdoc_inline_tag_normalizer'                => [
        'tags' => [
            'example',
            'id',
            'internal',
            'inheritdoc',
            'inheritdocs',
            'link',
            'source',
            'toc',
            'tutorial',
            ],
    ],
    'phpdoc_no_access'                            => true,
    'phpdoc_no_package'                           => true,
    'phpdoc_no_useless_inheritdoc'                => true,
    'phpdoc_order'                                => true,
    'phpdoc_scalar'                               => true,
    'phpdoc_separation'                           => true,
    'phpdoc_single_line_var_spacing'              => true,
    'phpdoc_summary'                              => true,
    'phpdoc_to_comment'                           => false,
    'phpdoc_trim'                                 => true,
    'phpdoc_types'                                => true,
    'phpdoc_var_without_name'                     => true,
    'psr_autoloading'                             => true,
    'self_accessor'                               => true,
    'short_scalar_cast'                           => true,
    'simplified_null_return'                      => false,
    'single_blank_line_at_eof'                    => true,
    'blank_lines_before_namespace'                => true,
    'single_class_element_per_statement'          => true,
    'single_import_per_statement'                 => true,
    'single_line_after_imports'                   => true,
    'single_quote'                                => false,
    'single_space_around_construct'                => true,
    'list_syntax'                                 => [
        'syntax' => 'short',
    ],
    'space_after_semicolon'                       => true,
    'spaces_inside_parentheses'                   => true,
    'standardize_not_equals'                      => true,
    'statement_indentation'                       => true,
    'switch_case_semicolon_to_colon'              => true,
    'switch_case_space'                           => true,
    'ternary_operator_spaces'                     => true,
    'trailing_comma_in_multiline'                 => [
        'elements' => [
            'arrays',
            'arguments',
        ],
    ],
    'trim_array_spaces'                           => true,
    'type_declaration_spaces'                    => ['elements' => ['function']],
    'unary_operator_spaces'                       => true,
    'modifier_keywords'                            => [
        'elements' => [
            'property',
            'method',
        ],
    ],
    'whitespace_after_comma_in_array' => true,
];

$config = new PhpCsFixer\Config();

return $config
             ->setRules($rules)
             ->setUsingCache(true)
             ->setRiskyAllowed(true)
             ->setFinder(
                 Finder::create()
                       ->in(__DIR__)
                       ->exclude([
                           'apps',
                           'lib',
                           'vendor',
                           'node_modules',
                           'phpdocker',
                           'storage',
                           'tests/cache',
                           'public/client',
                       ])
                       ->notName('*.md')
                       ->notName('*.xml')
                       ->notName('*.yml')
                       ->notName('*.blade.php')
             );
