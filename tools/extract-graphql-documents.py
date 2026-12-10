"""Print the GraphQL documents precompiled in the BoxOffice web app bundle as .graphql files.

The helpers' queries are subsets of these documents: rerun this when the web app changes its queries.

Usage, with the bundle downloaded in its own directory:
    python3 -I tools/extract-graphql-documents.py <output dir> <bundle dir>/*.js

Operations land in <output dir>/<root namespace>/<kind>.<Name>.graphql, fragments in <output dir>/_fragments/.
The downloaded JS is parsed as data, never executed.
"""

import collections
import json
import pathlib
import re
import sys

DOCUMENT_START = re.compile(r'\{kind:"Document",definitions:\[')


def literal_at(source, start):
    depth, i = 0, start
    while i < len(source):
        char = source[i]
        if char == '"':
            i += 1
            while source[i] != '"':
                i += 2 if source[i] == '\\' else 1
        elif char in '{[':
            depth += 1
        elif char in '}]':
            depth -= 1
            if depth == 0:
                return source[start:i + 1]
        i += 1
    raise ValueError('unbalanced literal')


def to_json(literal):
    out, i = [], 0
    while i < len(literal):
        char = literal[i]
        if char == '"':
            j = i + 1
            while literal[j] != '"':
                j += 2 if literal[j] == '\\' else 1
            out.append(literal[i:j + 1])
            i = j + 1
            continue
        identifier = re.match(r'[A-Za-z_$][\w$]*', literal[i:])
        if identifier:
            word = identifier.group(0)
            i += len(word)
            if literal[i:i + 1] == ':':
                out.append(json.dumps(word))
            else:
                # loc.source.body points to a JS variable holding the source text
                out.append('null')
            continue
        if literal.startswith('!0', i):
            out.append('true')
            i += 2
            continue
        if literal.startswith('!1', i):
            out.append('false')
            i += 2
            continue
        out.append(char)
        i += 1
    return json.loads(''.join(out))


def print_type(node):
    if node['kind'] == 'NamedType':
        return node['name']['value']
    if node['kind'] == 'ListType':
        return f"[{print_type(node['type'])}]"
    return f"{print_type(node['type'])}!"


def print_value(node):
    kind = node['kind']
    if kind == 'Variable':
        return '$' + node['name']['value']
    if kind == 'StringValue':
        return json.dumps(node['value'])
    if kind in ('IntValue', 'FloatValue', 'EnumValue'):
        return str(node['value'])
    if kind == 'BooleanValue':
        return 'true' if node['value'] else 'false'
    if kind == 'NullValue':
        return 'null'
    if kind == 'ListValue':
        return '[' + ', '.join(print_value(v) for v in node['values']) + ']'
    if kind == 'ObjectValue':
        return '{' + ', '.join(f"{f['name']['value']}: {print_value(f['value'])}" for f in node['fields']) + '}'
    raise ValueError(kind)


def print_arguments(argument_list):
    if not argument_list:
        return ''
    return '(' + ', '.join(f"{a['name']['value']}: {print_value(a['value'])}" for a in argument_list) + ')'


def print_directives(directive_list):
    return ''.join(f" @{d['name']['value']}{print_arguments(d.get('arguments'))}" for d in directive_list or [])


def print_selection_set(selection_set, indent):
    lines = []
    for selection in selection_set['selections']:
        pad = '  ' * indent
        kind = selection['kind']
        if kind == 'FragmentSpread':
            lines.append(f"{pad}...{selection['name']['value']}{print_directives(selection.get('directives'))}")
            continue
        if kind == 'Field':
            alias = f"{selection['alias']['value']}: " if selection.get('alias') else ''
            head = f"{pad}{alias}{selection['name']['value']}{print_arguments(selection.get('arguments'))}"
        else:
            condition = f" on {selection['typeCondition']['name']['value']}" if selection.get('typeCondition') else ''
            head = f"{pad}...{condition}"
        head += print_directives(selection.get('directives'))
        if selection.get('selectionSet'):
            lines += [head + ' {', *print_selection_set(selection['selectionSet'], indent + 1), pad + '}']
        else:
            lines.append(head)
    return lines


def print_definition(definition):
    if definition['kind'] == 'FragmentDefinition':
        head = f"fragment {definition['name']['value']} on {definition['typeCondition']['name']['value']}"
    else:
        variable_list = definition.get('variableDefinitions') or []
        variables = ''
        if variable_list:
            variables = '(' + ', '.join(
                f"${v['variable']['name']['value']}: {print_type(v['type'])}"
                + (f" = {print_value(v['defaultValue'])}" if v.get('defaultValue') else '')
                for v in variable_list
            ) + ')'
        name = definition['name']['value'] if definition.get('name') else ''
        head = f"{definition['operation']} {name}{variables}"
    head += print_directives(definition.get('directives'))
    return '\n'.join([head + ' {', *print_selection_set(definition['selectionSet'], 1), '}'])


def root_namespace(operation):
    first = operation['selectionSet']['selections'][0]
    if first['name']['value'] != 'viewer':
        return first['name']['value']
    inner = [
        s['name']['value'] for s in first['selectionSet']['selections']
        if s['kind'] == 'Field' and s['name']['value'] not in ('id', '__typename')
    ]
    return f"viewer.{inner[0] if inner else '_'}"


def main(output_dir, bundle_file_list):
    output = pathlib.Path(output_dir)
    (output / '_fragments').mkdir(parents=True, exist_ok=True)
    operation_count, fragment_count = collections.Counter(), 0
    for bundle_file in bundle_file_list:
        source = pathlib.Path(bundle_file).read_text(errors='replace')
        for match in DOCUMENT_START.finditer(source):
            document = to_json(literal_at(source, match.start()))
            for definition in document['definitions']:
                if definition['kind'] == 'FragmentDefinition':
                    path = output / '_fragments' / f"{definition['name']['value']}.graphql"
                    fragment_count += 1
                elif definition.get('name'):
                    namespace = root_namespace(definition)
                    path = output / namespace / f"{definition['operation']}.{definition['name']['value']}.graphql"
                    path.parent.mkdir(exist_ok=True)
                    operation_count[namespace] += 1
                else:
                    continue
                path.write_text(print_definition(definition) + '\n')
    print(f"operations: {sum(operation_count.values())}, fragment definitions: {fragment_count}")


if __name__ == '__main__':
    main(sys.argv[1], sys.argv[2:])
