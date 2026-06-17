<?php
require_once("../includes/header.php");
require_once("../includes/pdo.php");

global $PDO;

if (empty($_SESSION['csrf_admin'])) {
    $_SESSION['csrf_admin'] = bin2hex(random_bytes(16));
}

$tab = $_GET['tab'] ?? 'dashboard';
$allowed = ['dashboard','players','content','signalements','bans','economy'];
if (!in_array($tab, $allowed, true)) $tab = 'dashboard';

$flash = $_SESSION['admin_flash'] ?? null;
unset($_SESSION['admin_flash']);

?>
<head>
  <title>Admin - Farmer's Town</title>
  <link rel="stylesheet" href="../assets/style/style_admin.css">
</head>
<body>

<div class="admin-shell">

  <aside class="sidebar">
    <div class="brand">
      <div class="title">
        <b>Admin</b><br>
        <small>Farmer's Town</small>
      </div>
    </div>

    <nav class="nav">
      <a href="?tab=dashboard" class="<?= $tab==='dashboard'?'active':'' ?>">
        <div>
          <div>Dashboard</div>
        </div>
      </a>

      <a href="?tab=players" class="<?= $tab==='players'?'active':'' ?>">
        <div>
          <div>Joueurs</div>
        </div>
      </a>

      <a href="?tab=content" class="<?= $tab==='content'?'active':'' ?>">
        <div>
          <div>Contenu</div>
        </div>
      </a>


      <a href="?tab=signalements" class="<?= $tab==='signalements'?'active':'' ?>">
        <div>
          <div>report</div>
        </div>
      </a>

      <a href="?tab=bans" class="<?= $tab==='bans'?'active':'' ?>">
        <div>
          <div>Bannissements</div>
        </div>
      </a>

      <a href="?tab=economy" class="<?= $tab==='economy'?'active':'' ?>">
        <div>
          <div>Économie</div>
        </div>
      </a>
    </nav>
  </aside>

  <div class="content">
    <div class="topbar">
      <h1><?= ($tab==='dashboard'?'Vue d’ensemble':($tab==='players'?'Joueurs':($tab==='content'?'Contenu':($tab==='signalements'?'Signalements':($tab==='bans'?'Bannissements':'Économie'))))) ?></h1>
      <div class="meta">
        <a class="btn btn-muted" href="chooseadmin.php?mode=game">Retour au jeu</a>
      </div>
    </div>

    <section class="main">

      <?php if ($flash): ?>
        <div class="flash <?= $flash['type']==='ok'?'ok':'err' ?>">
          <?= htmlspecialchars($flash['message'] ?? '') ?>
        </div>
      <?php endif; ?>

      <?php if ($tab === 'dashboard'): ?>
        <?php
          $stats = $PDO->adminGetStats();
          $tops = $PDO->adminGetTopSales();
          $topStock = $PDO->adminGetTopStock();
        ?>

        <div class="grid-3">
          <div class="card">
            <div class="kpi">
              <div>
                <b><?= $stats['players_total'] ?? 0 ?></b>
                <div class="small">Joueurs</div>
              </div>
              <span class="badge"><?= $stats['players_admin'] ?? 0 ?> admin</span>
            </div>
          </div>

          <div class="card">
            <div class="kpi">
              <div>
                <b><?= $stats['reports_open'] ?? 0 ?></b>
                <div class="small">Signalements ouverts</div>
              </div>
              <span class="badge open">À traiter</span>
            </div>
          </div>

          <div class="card">
            <div class="kpi">
              <div>
                <b><?= $stats['bans_active'] ?? 0 ?></b>
                <div class="small">Bans actifs</div>
              </div>
              <span class="badge">Modération</span>
            </div>
          </div>
        </div>

        <div class="grid-2">
          <div class="card">
            <div class="section-title">
              <div>
                <h2>Stats de ventes</h2>
              </div>
              <span class="pill">Total vendu : <b><?= $stats['sales_total_qty'] ?? 0 ?></b></span>
            </div>

            <table class="table">
              <tr><th>Culture</th><th>Qté vendue</th></tr>
              <?php foreach ($tops as $row): ?>
                <tr>
                  <td><?= htmlspecialchars($row['culturename']) ?></td>
                  <td><?= (int)$row['qte_vendue'] ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($tops)): ?>
                <tr><td colspan="2">Aucune donnée.</td></tr>
              <?php endif; ?>
            </table>
          </div>

          <div class="card">
            <div class="section-title">
              <div>
                <h2>Récoltes / stock global</h2>
              </div>
              <span class="pill">Total en stock : <b><?= $stats['stock_total_qty'] ?? 0 ?></b></span>
            </div>

            <table class="table">
              <tr><th>Culture</th><th>Qté en stock</th></tr>
              <?php foreach ($topStock as $row): ?>
                <tr>
                  <td><?= htmlspecialchars($row['culturename']) ?></td>
                  <td><?= (int)$row['qty'] ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($topStock)): ?>
                <tr><td colspan="2">Aucune donnée.</td></tr>
              <?php endif; ?>
            </table>
          </div>
        </div>

      <?php elseif ($tab === 'players'): ?>
        <?php
          $q = trim($_GET['q'] ?? '');
          $selectedId = (int)($_GET['id'] ?? 0);
          $players = $PDO->adminListPlayers($q, 80);
          $selected = null;
          $selectedStock = [];
          $selectedQuests = [];
          $cultures = $PDO->getCulture();

          if ($selectedId > 0) {
            $selected = $PDO->adminGetPlayerById($selectedId);
            if ($selected) {
              $selectedStock = $PDO->adminGetPlayerStock($selectedId);
              $selectedQuests = $PDO->getPlayerQuests($selectedId)['quest'] ?? [];
            }
          }
        ?>

        <div class="card">
          <div class="section-title">
            <div>
              <h2>Recherche joueur</h2>
              <p>Par pseudo, email ou ID</p>
            </div>
          </div>

          <form method="get" class="form-row">
            <input type="hidden" name="tab" value="players">
            <div>
              <label>Recherche</label>
              <input type="text" name="q" value="<?= htmlspecialchars($q) ?>">
            </div>
            <div class="admin-flex-end">
              <button class="btn" type="submit">Rechercher</button>
              <a class="btn btn-muted" href="?tab=players">Réinitialiser</a>
            </div>
          </form>

          <div class="admin-mt-10">
            <table class="table">
              <tr>
                <th>ID</th><th>Pseudo</th><th>Email</th><th>Solde</th><th>XP</th><th>Admin</th><th>Ban</th><th></th>
              </tr>
              <?php foreach ($players as $p): ?>
                <tr>
                  <td><?= (int)$p['playerid'] ?></td>
                  <td><?= htmlspecialchars($p['playerpseudo']) ?></td>
                  <td class="mono"><?= htmlspecialchars($p['playeremail']) ?></td>
                  <td><?= htmlspecialchars($p['playersolde']) ?></td>
                  <td><?= (int)$p['playerxp'] ?></td>
                  <td><?= (int)$p['playeradmin'] ? 'Oui' : 'Non' ?></td>
                  <td>
                    <?php if (!empty($p['playerbanneduntil']) && strtotime($p['playerbanneduntil']) > time()): ?>
                      <span class="badge open">Actif</span>
                      <div class="small"><?= htmlspecialchars($p['playerbanneduntil']) ?></div>
                    <?php else: ?>
                      <span class="badge">—</span>
                    <?php endif; ?>
                  </td>
                  <td><a class="btn btn-muted" href="?tab=players&q=<?= urlencode($q) ?>&id=<?= (int)$p['playerid'] ?>">Éditer</a></td>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($players)): ?>
                <tr><td colspan="8">Aucun résultat.</td></tr>
              <?php endif; ?>
            </table>
          </div>
        </div>

        <?php if ($selected): ?>
          <div class="card">
            <div class="section-title">
              <div>
                <h2>Édition du joueur #<?= (int)$selected['playerid'] ?> — <?= htmlspecialchars($selected['playerpseudo']) ?></h2>
                <p>Modifie le solde, l’XP, la capacité de stock, l’admin, le ban et l’inventaire.</p>
              </div>
            </div>

            <form method="post" action="../includes/actions/admin_actions.php">
              <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_admin']) ?>">
              <input type="hidden" name="action" value="update_player_full">
              <input type="hidden" name="playerid" value="<?= (int)$selected['playerid'] ?>">

              <div class="form-row">
                <div>
                  <label>Solde</label>
                  <input type="number" step="0.01" name="playersolde" value="<?= htmlspecialchars($selected['playersolde']) ?>">
                </div>
                <div>
                  <label>XP</label>
                  <input type="number" name="playerxp" value="<?= (int)$selected['playerxp'] ?>">
                </div>
                <div>
                  <label>Stock max</label>
                  <input type="number" name="playerstockmax" value="<?= (int)$selected['playerstockmax'] ?>">
                </div>
                <div>
                  <label>Indice éco</label>
                  <input type="number" name="playerindiceeco" value="<?= htmlspecialchars($selected['playerindiceeco']) ?>">
                </div>
              </div>

              <div class="form-row">
                <div>
                  <label>Admin</label>
                  <select name="playeradmin">
                    <option value="0" <?= (int)$selected['playeradmin']===0?'selected':'' ?>>Non</option>
                    <option value="1" <?= (int)$selected['playeradmin']===1?'selected':'' ?>>Oui</option>
                  </select>
                </div>
                <div>
                  <label>Signalements (compteur)</label>
                  <input type="number" name="playersignalement" value="<?= (int)$selected['playersignalement'] ?>">
                </div>
              </div>

              <div class="form-row">
                <div>
                  <label>Banni jusqu’à</label>
                  <input type="datetime-local" name="banneduntil" value="<?= !empty($selected['playerbanneduntil']) ? date('Y-m-d\TH:i', strtotime($selected['playerbanneduntil'])) : '' ?>">
                </div>
                <div>
                  <label>Raison du ban</label>
                  <input type="text" name="banreason" value="<?= htmlspecialchars($selected['playerbanreason'] ?? '') ?>" placeholder="Raison…">
                </div>
              </div>

              <div class="admin-flex-end admin-mt-10">
                <button class="btn" type="submit">Enregistrer</button>
                <button class="btn btn-danger" type="submit" name="unban" value="1">Débannir</button>
              </div>
            </form>
          </div>

          <div class="grid-2">
            <div class="card">
              <div class="section-title">
                <div>
                  <h2>Inventaire (stock)</h2>
                  <p>Quantités par culture (table <span class="mono">stock</span>)</p>
                </div>
              </div>

              <table class="table">
                <tr><th>Culture</th><th>Quantité</th><th></th></tr>
                <?php
                  // Index actuel
                  $idx = [];
                  foreach ($selectedStock as $s) { $idx[(int)$s['cultureid']] = (int)$s['quantite']; }
                ?>
                <?php foreach ($cultures as $c): ?>
                  <?php $cid = (int)$c['cultureid']; ?>
                  <tr>
                    <td><?= htmlspecialchars($c['culturename']) ?></td>
                    <td class="admin-w-180">
                      <form method="post" action="../includes/actions/admin_actions.php" class="admin-flex-center-gap">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_admin']) ?>">
                        <input type="hidden" name="action" value="update_stock">
                        <input type="hidden" name="playerid" value="<?= (int)$selected['playerid'] ?>">
                        <input type="hidden" name="cultureid" value="<?= $cid ?>">
                        <input type="number" name="quantite" value="<?= (int)($idx[$cid] ?? 0) ?>" min="0">
                        <button class="btn btn-muted" type="submit">OK</button>
                      </form>
                    </td>
                    <td class="small"> </td>
                  </tr>
                <?php endforeach; ?>
              </table>
            </div>

            <div class="card">
              <div class="section-title">
                <div>
                  <h2>Quêtes</h2>
                  <p>Progression et validation (table <span class="mono">quete</span>)</p>
                </div>
                <span class="pill">Réussies : <b><?= (int)array_sum(array_map(fn($q)=>((int)($q['completer']??0)===1?1:0), $selectedQuests)) ?></b></span>
              </div>

              <table class="table">
                <tr><th>Palier</th><th>Quête</th><th>Progression</th><th>OK</th><th>Suppr.</th></tr>
                <?php foreach ($selectedQuests as $qt): ?>
                  <tr>
                    <td><?= (int)$qt['palier'] ?></td>
                    <td>
                      <b><?= htmlspecialchars($qt['nom']) ?></b><br>
                      <span class="small"><?= htmlspecialchars($qt['action']) ?> — <?= htmlspecialchars($qt['ressource']) ?></span>
                    </td>
                    <td style="width:220px">
                      <form method="post" action="../includes/actions/admin_actions.php" class="admin-flex-center-gap-8">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_admin']) ?>">
                        <input type="hidden" name="action" value="update_quest">
                        <input type="hidden" name="playerid" value="<?= (int)$selected['playerid'] ?>">
                        <input type="hidden" name="queteid" value="<?= (int)$qt['id'] ?>">
                        <input type="number" name="suivi" value="<?= (int)$qt['suiviRessource'] ?>" min="0" class="admin-max-90">
                        <span class="small">/ <?= (int)$qt['nbrRessource'] ?></span>
                        <select name="completer" class="admin-max-120">
                          <option value="0" <?= (int)$qt['completer']===0?'selected':'' ?>>Non</option>
                          <option value="1" <?= (int)$qt['completer']===1?'selected':'' ?>>Oui</option>
                        </select>
                        <button class="btn btn-muted" type="submit">OK</button>
                      </form>
                    </td>
                    <td><?= (int)$qt['completer']===1 ? '<span class="badge resolved">OK</span>' : '<span class="badge">—</span>' ?></td>
                    <td class="admin-w-90">
                      <form method="post" action="../includes/actions/admin_actions.php" onsubmit="return confirm('Supprimer cette quête ?');">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_admin']) ?>">
                        <input type="hidden" name="action" value="delete_quest">
                        <input type="hidden" name="playerid" value="<?= (int)$selected['playerid'] ?>">
                        <input type="hidden" name="queteid" value="<?= (int)$qt['id'] ?>">
                        <button class="btn btn-danger" type="submit">Suppr.</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <?php if (empty($selectedQuests)): ?>
                  <tr><td colspan="5">Aucune quête trouvée.</td></tr>
                <?php endif; ?>
              </table>

              <hr class="admin-hr-soft">
              <h3 class="admin-h3-tight">Ajouter une quête au joueur</h3>
              <form method="post" action="../includes/actions/admin_actions.php" class="form-row admin-quest-add-grid">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_admin']) ?>">
                <input type="hidden" name="action" value="add_quest">
                <input type="hidden" name="playerid" value="<?= (int)$selected['playerid'] ?>">

                <div>
                  <label>Palier</label>
                  <input type="number" name="palier" value="0" min="0">
                </div>
                <div>
                  <label>Nom</label>
                  <input type="text" name="nom" required>
                </div>
                <div>
                  <label>Action</label>
                  <input type="text" name="action_nom" placeholder="récolter/avoir/posséder" required>
                </div>
                <div>
                  <label>Ressource</label>
                  <input type="text" name="ressource" required>
                </div>
                <div>
                  <label>Quantité</label>
                  <input type="number" name="nbr" value="1" min="1" required>
                </div>

                <div class="admin-grid-span-all admin-flex-end">
                  <button class="btn" type="submit">Ajouter la quête</button>
                </div>
              </form>

            </div>
          </div>
        <?php endif; ?>

      
      <?php elseif ($tab === 'content'): ?>
        <?php
          $cultures = $PDO->getCulture();
          $animals = $PDO->getAnimals();
          $products = $PDO->getProducts();
        ?>

        <div class="grid-2">
          <div class="card">
            <div class="section-title">
              <div>
                <h2>Ajouter une culture</h2>
                <p>ID = niveau.</p>
              </div>
            </div>

            <form method="post" action="../includes/actions/admin_actions.php" enctype="multipart/form-data" class="form-row">
              <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_admin']) ?>">
              <input type="hidden" name="action" value="add_crop">

              <div><label>Niveau</label><input type="number" name="niveau" min="1" max="99" required></div>
              <div><label>Nom</label><input type="text" name="nom" required></div>
              <div><label>Prix achat</label><input type="number" step="0.01" name="prix" required></div>
              <div><label>Temps (HH:MM:SS)</label><input type="text" name="temps" placeholder="00:05:00" required></div>
              <div><label>Min récolte</label><input type="number" name="min" min="0" required></div>
              <div><label>Max récolte</label><input type="number" name="max" min="0" required></div>
              <div><label>Saison</label><input type="text" name="saison" placeholder="été/hiver/..." required></div>

              <div class="admin-grid-span-all">
                <label>Images : culture_NOM.png + NOM_0/25/50/75/100.png. Il faut importer toutes les image d'un coup</label>
                <input type="file" name="crop_images[]" accept=".png" multiple required>
                <div class="small">Nommage exemple: <span class="mono">culture_NOM.png</span> et <span class="mono">NOM_0.png</span> … <span class="mono">NOM_100.png</span></div>
              </div>

              <div class="admin-grid-span-all admin-flex-end">
                <button class="btn" type="submit">Créer la culture</button>
              </div>
            </form>
          </div>

          <div class="card">
            <div class="section-title">
              <div>
                <h2>Ajouter un animal</h2>
                <p>ID imposé = <b>niveau + 1000</b>. Loots configurables.</p>
              </div>
            </div>

            <form method="post" action="../includes/actions/admin_actions.php" enctype="multipart/form-data" class="form-row">
              <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_admin']) ?>">
              <input type="hidden" name="action" value="add_animal">

              <div><label>Niveau</label><input type="number" name="niveau" min="1" max="99" required></div>
              <div><label>Nom</label><input type="text" name="nom" required></div>
              <div><label>Prix achat</label><input type="number" step="0.01" name="prix" required></div>
              <div><label>Temps (HH:MM:SS)</label><input type="text" name="temps" placeholder="00:10:00" required></div>
              <div><label>Récolte globale min</label><input type="number" name="min" min="0" required></div>
              <div><label>Récolte globale max</label><input type="number" name="max" min="0" required></div>

              <div class="admin-grid-span-all">
                <label>Image animal (PNG) : NOM.png</label>
                <input type="file" name="animal_image" accept=".png" required>
              </div>

              <div class="admin-grid-span-all">
                <h3 class="admin-h3-block">Loots (jusqu’à 5 ici)</h3>
                <div class="small">Chaque loot : nom + prix + qté min/max + image (PNG). Les IDs loot seront auto dans la plage de l’animal.</div>
              </div>

              <?php for ($i=0; $i<5; $i++): ?>
                <div><label>Loot #<?= $i+1 ?> nom</label><input type="text" name="loot_nom[]"></div>
                <div><label>Prix vente</label><input type="number" step="0.01" name="loot_prix[]"></div>
                <div><label>Qté min</label><input type="number" name="loot_min[]"></div>
                <div><label>Qté max</label><input type="number" name="loot_max[]"></div>
                <div><label>Image</label><input type="file" name="loot_img[]" accept=".png"></div>
              <?php endfor; ?>

              <div class="admin-grid-span-all admin-flex-end">
                <button class="btn" type="submit">Créer l’animal</button>
              </div>
            </form>
          </div>
        </div>

        <div class="grid-3">
          <div class="card">
            <div class="section-title"><div><h2>Cultures existantes</h2><p>cultureid &lt; 100</p></div></div>
            <table class="table">
              <tr><th>ID</th><th>Nom</th><th>Prix</th><th></th></tr>
              <?php foreach ($cultures as $c): if ((int)$c['cultureid']>=100) continue; ?>
                <tr>
                  <td><?= (int)$c['cultureid'] ?></td>
                  <td><?= htmlspecialchars($c['culturename']) ?></td>
                  <td><?= htmlspecialchars($c['cultureprix']) ?></td>
                  <td class="admin-w-90">
                    <form method="post" action="../includes/actions/admin_actions.php" onsubmit="return confirm('Supprimer cette culture ?');">
                      <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_admin']) ?>">
                      <input type="hidden" name="action" value="delete_culture">
                      <input type="hidden" name="cultureid" value="<?= (int)$c['cultureid'] ?>">
                      <button class="btn btn-danger" type="submit">Suppr.</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </table>
          </div>

          <div class="card">
            <div class="section-title"><div><h2>Animaux existants</h2><p>cultureid &gt;= 1000</p></div></div>
            <table class="table">
              <tr><th>ID</th><th>Nom</th><th>Prix</th><th></th></tr>
              <?php foreach ($animals as $a): ?>
                <tr>
                  <td><?= (int)$a['cultureid'] ?></td>
                  <td><?= htmlspecialchars($a['culturename']) ?></td>
                  <td><?= htmlspecialchars($a['cultureprix']) ?></td>
                  <td class="admin-w-90">
                    <form method="post" action="../includes/actions/admin_actions.php" onsubmit="return confirm('Supprimer cet animal ?');">
                      <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_admin']) ?>">
                      <input type="hidden" name="action" value="delete_animal">
                      <input type="hidden" name="cultureid" value="<?= (int)$a['cultureid'] ?>">
                      <button class="btn btn-danger" type="submit">Suppr.</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </table>
          </div>

          <div class="card">
            <div class="section-title"><div><h2>Loots existants</h2><p>cultureid 100..999</p></div></div>
            <table class="table">
              <tr><th>ID</th><th>Nom</th><th>Prix</th><th></th></tr>
              <?php foreach ($products as $p): ?>
                <tr>
                  <td><?= (int)$p['cultureid'] ?></td>
                  <td><?= htmlspecialchars($p['culturename']) ?></td>
                  <td><?= htmlspecialchars($p['cultureprix']) ?></td>
                  <td class="admin-w-90">
                    <form method="post" action="../includes/actions/admin_actions.php" onsubmit="return confirm('Supprimer ce loot ?');">
                      <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_admin']) ?>">
                      <input type="hidden" name="action" value="delete_loot">
                      <input type="hidden" name="cultureid" value="<?= (int)$p['cultureid'] ?>">
                      <button class="btn btn-danger" type="submit">Suppr.</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </table>
          </div>
        </div>

      <?php elseif ($tab === 'signalements'): ?>

        <?php
          $reports = $PDO->adminListSignalements('', '', 200);
        ?>
        <div class="card">
          <div class="section-title">
            <div>
              <h2>Liste des signalements</h2>
              <p>Tous les signalements sont listés ici, pour traitement.</p>
            </div>
          </div>

          <table class="table">
            <tr>
              <th>ID</th><th>Créé</th><th>Reporter</th><th>Signalé</th><th>Raison</th><th>Statut</th><th>Note admin</th><th>Action</th>
            </tr>

            <?php foreach ($reports as $r): ?>
              <tr>
                <td>#<?= (int)$r['reportid'] ?></td>
                <td class="small"><?= htmlspecialchars($r['created_at']) ?></td>
                <td><?= htmlspecialchars($r['reporter_name'] ?? '—') ?> <span class="small">(#<?= (int)($r['reporter_playerid'] ?? 0) ?>)</span></td>
                <td><b><?= htmlspecialchars($r['reported_name'] ?? '') ?></b> <span class="small">(#<?= (int)$r['reported_playerid'] ?>)</span></td>
                <td><?= nl2br(htmlspecialchars($r['reason'])) ?></td>
                <td>
                  <span class="badge <?= htmlspecialchars($r['status']) ?>"><?= htmlspecialchars($r['status']) ?></span>
                </td>
                <td>
                  <form method="post" action="../includes/actions/admin_actions.php" class="admin-flex-center-gap-8">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_admin']) ?>">
                    <input type="hidden" name="action" value="update_report">
                    <input type="hidden" name="reportid" value="<?= (int)$r['reportid'] ?>">
                    <select name="status">
                      <option value="open" <?= $r['status']==='open'?'selected':'' ?>>open</option>
                      <option value="resolved" <?= $r['status']==='resolved'?'selected':'' ?>>resolved</option>
                      <option value="dismissed" <?= $r['status']==='dismissed'?'selected':'' ?>>dismissed</option>
                    </select>
                    <input type="text" name="admin_note" value="<?= htmlspecialchars($r['admin_note'] ?? '') ?>" placeholder="Note…">
                    <button class="btn btn-muted" type="submit">Appliquer</button>
                    <button class="btn btn-danger" type="submit" name="ban_from_report" value="1">Ban 72h</button>
                  </form>
                </td>
                <td>
                  <a class="btn btn-muted" href="?tab=players&id=<?= (int)$r['reported_playerid'] ?>">Voir joueur</a>
                </td>
              </tr>
            <?php endforeach; ?>

            <?php if (empty($reports)): ?>
              <tr><td colspan="8">Aucun signalement.</td></tr>
            <?php endif; ?>
          </table>
        </div>

      <?php elseif ($tab === 'bans'): ?>
        <?php
          $q = trim($_GET['q'] ?? '');
          $players = $PDO->adminListPlayers($q, 80);
          $bans = $PDO->adminListActiveBans(120);
        ?>

        <div class="grid-2">
          <div class="card">
            <div class="section-title">
              <div>
                <h2>Ban / Unban rapide</h2>
                <p>Recherche un joueur puis ban/unban</p>
              </div>
            </div>

            <form method="get" class="form-row">
              <input type="hidden" name="tab" value="bans">
              <div>
                <label>Recherche joueur</label>
                <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="pseudo / email / id">
              </div>
              <div class="admin-flex-end">
                <button class="btn" type="submit">Rechercher</button>
              </div>
            </form>

            <table class="table admin-mt-10">
              <tr><th>ID</th><th>Pseudo</th><th>Ban actif</th><th>Action</th></tr>
              <?php foreach ($players as $p): ?>
                <tr>
                  <td><?= (int)$p['playerid'] ?></td>
                  <td><?= htmlspecialchars($p['playerpseudo']) ?></td>
                  <td>
                    <?php if (!empty($p['playerbanneduntil']) && strtotime($p['playerbanneduntil']) > time()): ?>
                      <span class="badge open">Oui</span>
                      <div class="small"><?= htmlspecialchars($p['playerbanneduntil']) ?></div>
                    <?php else: ?>
                      <span class="badge">Non</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <form method="post" action="../includes/actions/admin_actions.php" class="admin-flex-center-gap-8">
                      <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_admin']) ?>">
                      <input type="hidden" name="playerid" value="<?= (int)$p['playerid'] ?>">
                      <input type="hidden" name="action" value="ban_player">
                      <input type="number" name="duration_hours" value="72" min="1" class="admin-max-100">
                      <input type="text" name="reason" value="Ban admin" placeholder="Raison…">
                      <button class="btn btn-danger" type="submit">Ban</button>
                    </form>
                    <form method="post" action="../includes/actions/admin_actions.php" class="admin-mt-10">
                      <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_admin']) ?>">
                      <input type="hidden" name="action" value="unban_player">
                      <input type="hidden" name="playerid" value="<?= (int)$p['playerid'] ?>">
                      <button class="btn" type="submit">Unban</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($players)): ?>
                <tr><td colspan="4">Aucun joueur.</td></tr>
              <?php endif; ?>
            </table>
          </div>

          <div class="card">
            <div class="section-title">
              <div>
                <h2>Historique récent</h2>
                <p>Derniers bans enregistrés</p>
              </div>
            </div>

            <table class="table">
              <tr><th>Date</th><th>Joueur</th><th>Jusqu’à</th><th>Raison</th></tr>
              <?php foreach ($bans as $b): ?>
                <tr>
                  <td class="small"><?= htmlspecialchars($b['created_at']) ?></td>
                  <td><?= htmlspecialchars($b['playerpseudo'] ?? '') ?> <span class="small">(#<?= (int)$b['playerid'] ?>)</span></td>
                  <td class="small"><?= htmlspecialchars($b['banned_until']) ?></td>
                  <td><?= htmlspecialchars($b['reason']) ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($bans)): ?>
                <tr><td colspan="4">Aucun historique.</td></tr>
              <?php endif; ?>
            </table>
          </div>
        </div>

      <?php elseif ($tab === 'economy'): ?>
        <?php
          $cultures = $PDO->getCulture();
        ?>
        <div class="card">
          <div class="section-title">
            <div>
              <h2>Prix des cultures</h2>
              <p>Changer les prix d’achat et de vente.</p>
            </div>
          </div>

          <table class="table">
            <tr><th>ID</th><th>Culture</th><th>Prix achat</th><th>Prix vente</th><th>Action</th></tr>
            <?php foreach ($cultures as $c): ?>
              <tr>
                <td><?= (int)$c['cultureid'] ?></td>
                <td><b><?= htmlspecialchars($c['culturename']) ?></b></td>
                <td>
                  <form method="post" action="../includes/actions/admin_actions.php" class="admin-flex-center-gap-8">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_admin']) ?>">
                    <input type="hidden" name="action" value="update_culture_prices">
                    <input type="hidden" name="cultureid" value="<?= (int)$c['cultureid'] ?>">
                    <input type="number" step="0.01" name="cultureprix" value="<?= htmlspecialchars($c['cultureprix'] ?? '') ?>" class="admin-max-120" aria-label="Prix achat">
                  </form>
                </td>
                <td>
                  <form method="post" action="../includes/actions/admin_actions.php" class="admin-flex-center-gap-8">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_admin']) ?>">
                    <input type="hidden" name="action" value="update_culture_prices">
                    <input type="hidden" name="cultureid" value="<?= (int)$c['cultureid'] ?>">
                    <input type="number" step="0.01" name="prix_vente" value="<?= htmlspecialchars($c['prix_vente'] ?? '') ?>" class="admin-max-120" aria-label="Prix vente">
                  </form>
                </td>
                <td>
                  <form method="post" action="../includes/actions/admin_actions.php">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_admin']) ?>">
                    <input type="hidden" name="action" value="update_culture_prices">
                    <input type="hidden" name="cultureid" value="<?= (int)$c['cultureid'] ?>">
                    <input type="hidden" name="cultureprix" value="<?= htmlspecialchars($c['cultureprix'] ?? '') ?>">
                    <input type="hidden" name="prix_vente" value="<?= htmlspecialchars($c['prix_vente'] ?? '') ?>">
                    <button class="btn" type="submit">Enregistrer</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($cultures)): ?>
              <tr><td colspan="5">Aucune culture.</td></tr>
            <?php endif; ?>
          </table>
        </div>

      <?php endif; ?>

    </section>
  </div>

</div>
</body>
