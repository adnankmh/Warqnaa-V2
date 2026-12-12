part of 'main.dart';

/// A single account's active catalog. Offline play always uses the built-in rules.
class PlayerCatalog {
  final String token;
  final String server;
  final Map<String, Map> games;

  PlayerCatalog(this.token, this.server, this.games);

  static PlayerCatalog? parse(String token, String server, Object? rows) {
    if (rows is! List) return null;
    final supported = customerGamesR101.map((game) => game.id).toSet();
    final games = <String, Map>{};
    for (final row in rows) {
      if (row is! Map || row['key'] is! String) return null;
      final key = row['key'] as String;
      if (!supported.contains(key) || row['active'] == false || row['active'] == 0) continue;
      games[key] = row;
    }
    return PlayerCatalog(token, server, games);
  }

  String? text(String id, String field, String key) {
    final source = games[id]?[field];
    if (source is! Map) return null;
    final value = source[key];
    return value is String && value.trim().isNotEmpty ? value.trim() : null;
  }
}

extension PlayerContent on AppController {
  PlayerCatalog? get currentCatalog {
    final snapshot = _playerCatalog;
    if (!serverConnected || snapshot == null || snapshot.token != authToken ||
        snapshot.server != api.baseUrl) return null;
    return snapshot;
  }

  bool isGameVisible(GameInfo game) => currentCatalog?.games.containsKey(game.id) ?? true;
  List<GameInfo> get visibleGames => customerGamesR101.where(isGameVisible).toList(growable: false);

  String gameName(String id, [String? language]) {
    final lang = language ?? localeCode;
    return currentCatalog?.text(id, 'name', lang) ?? L.t(lang, id);
  }

  String? ruleNote(String id, String lang) => currentCatalog?.text(id, 'rules', 'rules_$lang');

  Future<bool> refreshPlayerCatalog() async {
    final token = authToken;
    final server = api.baseUrl;
    if (token == null || token.isEmpty || !serverConnected) return false;
    final request = ++_catalogRequest;
    try {
      final result = await api.bootstrap();
      if (request != _catalogRequest || token != authToken || server != api.baseUrl ||
          !serverConnected || result['ok'] == false) return false;
      final snapshot = PlayerCatalog.parse(token, server, result['games']);
      if (snapshot == null) return false;
      _playerCatalog = snapshot;
      refreshUi();
      return true;
    } catch (_) {
      return false;
    }
  }
}

const _englishRules = <String, GameRuleInfo>{
  'tarneeb': GameRuleInfo(icon:'🂡', players:'4', deck:'52 cards', hand:'13 each',
    play:'Partners sit opposite each other. Bid from 7 to 13. The highest bidder chooses trumps and leads.',
    legal:'Follow suit if you can. Otherwise play any card. The highest trump wins, or the highest card of the led suit if no trump is played.',
    win:'Make the bid to score the tricks taken. A failed bid costs its value. Reach the table target to win.'),
  'syrian_tarneeb': GameRuleInfo(icon:'🇸🇾', players:'4', deck:'52 cards', hand:'13 each',
    play:'Bid in partnerships and choose a trump suit. Play toward 61 points.',
    legal:'Follow the led suit when possible. A trump beats any non-trump.',
    win:'Score the contract and tricks. The higher score wins once the target is reached.'),
  'tarneeb_400': GameRuleInfo(icon:'4️⃣', players:'4', deck:'52 cards', hand:'13 each',
    play:'Each player bids individually. Partners combine scores and hearts are always trumps.',
    legal:'Follow suit when possible. The highest heart wins a trick containing hearts.',
    win:'Meeting or missing a bid adds or subtracts points. Reach the 400 target under the table rules.'),
  'trix': GameRuleInfo(icon:'🃏', players:'4', deck:'52 cards', hand:'13 each',
    play:'Each player chooses contracts in their kingdom. Avoid the king of hearts, queens, diamonds or tricks according to the contract.',
    legal:'Follow suit in trick contracts. In Trix, build suit sequences from the jacks.',
    win:'The highest combined score across the kingdoms wins.'),
  'trix_partner': GameRuleInfo(icon:'👥', players:'4', deck:'52 cards', hand:'13 each',
    play:'Play the Trix contracts in two partnerships. Partners sit opposite each other.',
    legal:'Follow suit in trick contracts. In Trix, extend a legal sequence in the same suit.',
    win:'Partners combine scores. The higher team total wins.'),
  'trix_complex': GameRuleInfo(icon:'👑', players:'4', deck:'52 cards', hand:'13 each',
    play:'Complex combines the king of hearts, queens, diamonds and trick penalties in one contract. Trix is played separately.',
    legal:'Follow suit when possible. All applicable penalties count in each captured trick.',
    win:'Add the Complex and Trix scores. The highest total wins.'),
  'hand': GameRuleInfo(icon:'🂮', players:'2–5', deck:'106 cards', hand:'14 each, starter 15',
    play:'The starter discards first. Then draw from the stock or discard pile, meld sets or runs and discard.',
    legal:'Meet the opening threshold before adding cards. If you draw a discard, use it as required by the table.',
    win:'Go out first. Cards left in other hands count against their owners.'),
  'hand_partner': GameRuleInfo(icon:'🤝', players:'4', deck:'106 cards', hand:'14 each, starter 15',
    play:'Play in two teams. The starter discards first. Then draw, meld and discard.',
    legal:'Once your team opens, you may add to your partner’s melds. You cannot add to an opposing meld.',
    win:'Go out to end the round. Count both partners’ scores and any cards left in hand.'),
  'saudi_hand': GameRuleInfo(icon:'🇸🇦', players:'2–5', deck:'106 cards', hand:'14 each, starter 15',
    play:'The starter discards first. On later turns draw, form sets or suited runs, then discard.',
    legal:'Respect the opening threshold and joker restrictions. End your turn with a valid discard.',
    win:'Empty your hand first. The remaining cards count against the other players.'),
  'banakil': GameRuleInfo(icon:'🎴', players:'2 or 4', deck:'106 cards', hand:'18 each, starter 19',
    play:'The starter discards first. Then draw and form melds of at least three cards. There is no opening score requirement.',
    legal:'Take a buried discard and every newer card above it. You can add to your partner’s melds but never to an opponent’s.',
    win:'Go out to end the round. Score melds and deduct cards left in hand.'),
  'baloot': GameRuleInfo(icon:'♠️', players:'4', deck:'32 cards', hand:'8 each',
    play:'Two teams choose Sun or Hokum and play eight tricks. Declare eligible combinations when allowed.',
    legal:'Follow suit. In Hokum the trump order, cutting and overtrumping rules also apply.',
    win:'Add card and declaration points. The team that reaches the target wins.'),
  'basra': GameRuleInfo(icon:'♦️', players:'2', deck:'52 cards', hand:'4 per deal',
    play:'Play one card to capture a matching card or a combination adding up to its value.',
    legal:'Jacks and the seven of diamonds have special capture rules. Clearing the table can earn a Basra.',
    win:'Count captures, scoring cards and Basras. The higher total wins.'),
};

GameRuleInfo localizedGameRules(String id, String lang) {
  final book = lang == 'en' ? _englishRules : gameRuleBook;
  return book[id] ?? gameRuleBook[id] ?? book['tarneeb']!;
}
