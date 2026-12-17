# Histórico de alterações — Catálogo público de cursos

O repositório não utiliza tags de distribuição. Use o histórico Git da branch estável correspondente ao Moodle como referência detalhada.

## Consolidação documental — 16/12/2026

- Documentadas as linhas `MOODLE_405_STABLE` e `MOODLE_501_STABLE`.
- Registrados os recursos recentes de filtro de categorias e controle da ementa.

## Controle de ementa por curso — 17/12/2026

- O padrão global de ementa passou a aceitar substituição por curso: herdar a configuração geral, exibir ou ocultar.
- A preferência é armazenada pelo plugin e administrada na navegação de configurações do curso por usuários com a capacidade nativa `moodle/course:update`.
- A mudança não altera o core do Moodle e não altera o conteúdo ou a visibilidade do curso; ela afeta somente a seção de ementa da página pública de detalhes.

## Moodle 5.1 — `MOODLE_501_STABLE`

- Versão `2026121602`, release `0.1.0`.
- Filtro de categoria hierárquico com grupos nativos, opção de filtrar cada categoria-pai e identação visual das subcategorias.
- Configuração administrativa para exibir ou ocultar a ementa na página de detalhes, sem alterar o conteúdo do curso.

## Moodle 4.5 — `MOODLE_405_STABLE`

- Versão `2026121602`, release `0.1.0`.
- Equivalência funcional do filtro hierárquico e do controle de ementa para a API do Moodle 4.5.

## Validação mais recente

Em 16/12/2026, no Moodle 5.1, foram confirmados: apresentação hierárquica das categorias, persistência do filtro, abertura da página de detalhes e comportamento esperado da ementa conforme a configuração administrativa. As verificações focalizadas não substituem o roteiro operacional de implantação com backup e reversão.
