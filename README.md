# Catálogo público de cursos

Plugin local Moodle `local_catalogo_publico` para descoberta pública de cursos. Ele não depende do tema Moocuems e pode ser usado por outros temas por meio de suas páginas públicas e do bloco de vitrine.

## Compatibilidade

- Moodle 4.5.x
- Versão atual: `2026110300`

## Recursos

- Busca por nome e resumo do curso.
- Filtros por categoria nativa e nível configurável.
- Paginação de resultados.
- Página pública de detalhes.
- Favoritos para usuários autenticados.
- Metadados opcionais: duração, nível, público, certificado e tutor.
- Ementa pública de cursos nos formatos Tópicos, Multitopic e OneTopic.

Somente cursos e categorias visíveis são apresentados. Cursos ocultos ou não elegíveis não aparecem em resultados e retornam 404 na URL pública de detalhes.

## Instalação

Copie este diretório para `local/catalogo_publico` e execute, na raiz do Moodle:

```sh
php admin/cli/upgrade.php --non-interactive
php admin/cli/purge_caches.php
```

## Administração

Em **Administração do site → Plugins → Plugins locais → Catálogo público de cursos**, é possível configurar:

- título do catálogo;
- rótulo da busca;
- textos dos botões da página de detalhes;
- `shortnames` de campos personalizados usados como metadados.

Os campos configurados precisam estar visíveis a todos e não podem ser campos de senha. Deixe um mapeamento vazio para desativá-lo.

## Páginas públicas

- Catálogo: `/local/catalogo_publico/index.php`
- Detalhes: `/local/catalogo_publico/details.php?id={id-do-curso}`
- Favoritos autenticados: `/local/catalogo_publico/favorites.php`

Para adicionar a superfície de descoberta à página inicial, instale também o bloco `block_catalogo_publico`.
