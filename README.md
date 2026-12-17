# Catálogo público de cursos

Componente Moodle `local_catalogo_publico` que fornecerá descoberta pública, filtros e detalhes de cursos sem depender de um tema específico.

O tema `theme_moocuems` integra-se somente pelas URLs públicas deste plugin.

## Compatibilidade e instalação

| Moodle | Branch recomendada | Versão atual do plugin |
| --- | --- | --- |
| 4.5.x | `MOODLE_405_STABLE` | `2026121602` |
| 5.1.x | `MOODLE_501_STABLE` | `2026121602` |

Instale a branch correspondente ao Moodle e execute `php admin/cli/upgrade.php --non-interactive`, seguido de `php admin/cli/purge_caches.php`, a partir da raiz da instalação Moodle. A vitrine `block_catalogo_publico` deve usar a branch da mesma linha do Moodle e ser instalada somente depois deste plugin.

## Administração

Em **Administração do site → Plugins → Plugins locais → Catálogo público de cursos**, é possível configurar título, rótulo de busca, botões, metadados e a exibição padrão da ementa na página de detalhes.

Quem possui a capacidade nativa de atualizar um curso encontra **Catálogo público** nas configurações daquele curso. Nessa tela pode manter a configuração geral ou optar por exibir ou ocultar a ementa somente para aquele curso.

O filtro de categorias usa a hierarquia nativa do Moodle: categorias-pai aparecem agrupadas e subcategorias são apresentadas com identação. A entrada **Todos em _categoria_** permite filtrar diretamente uma categoria-pai.

## Metadados opcionais

Em Administração do site > Plugins > Plugins locais > Catálogo público de cursos,
informe o nome curto do campo personalizado nativo para cada metadado desejado.
Deixe em branco para desativar. Apenas campos visíveis a todos e que não sejam
campos de senha são apresentados, independentemente do perfil de quem acessa.
O filtro de nível aceita campos de texto ou menu de seleção e aparece somente
quando há valores preenchidos em cursos elegíveis. Campos sem valor não são
exibidos na página de detalhes e não impedem a inclusão do curso no catálogo.

## Histórico e implantação

As mudanças consolidadas estão em [CHANGELOG.md](CHANGELOG.md). Para a implantação em produção juntamente com o tema Moocuems, siga o roteiro de backup, atualização, limpeza de cache e reversão documentado no repositório do tema.
