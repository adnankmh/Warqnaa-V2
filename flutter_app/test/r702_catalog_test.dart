import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:warqna_mobile/engines/local_game_engine.dart';
import 'package:warqna_mobile/main.dart';
import 'package:warqna_mobile/services/api_client.dart';

class CatalogApi extends WarqnaApiClient {
  final pending = <Completer<Map<String,dynamic>>>[];
  @override
  Future<Map<String,dynamic>> bootstrap() {
    final request = Completer<Map<String,dynamic>>();
    pending.add(request);
    return request.future;
  }
}

const fixture = {'games': [
  {'key':'hand','name':{'ar':'هاند الأبطال','en':'Champions Hand'},
   'rules':{'rules_ar':'قواعد خاصة','rules_en':'Tournament note'}},
  {'key':'trix','active':false},
  {'key':'unlisted'}
]};

void main() {
  test('Twelve game guides in English and Arabic match the local opening deals', () {
    expect(customerGamesR101.length, 12);
    for (final game in customerGamesR101) {
      final info = localizedGameRules(game.id, 'en');
      expect(info.play, isNotEmpty);
      expect(RegExp(r'[ء-ي]').hasMatch([info.deck,info.hand,info.play,info.legal,info.win].join()), isFalse, reason:game.id);
      if (gameFamilyR36(game.id) != 'meld') continue;
      final session = LocalGameSession(gameId: game.id, humanName: 'Player', seed: 7);
      final state = session.room()['state'] as Map;
      final count = (state['hand'] as List).length;
      expect(info.hand, contains('starter $count'));
      expect(localizedGameRules(game.id, 'ar').hand, contains('${count - 1}'));
    }
  });

  test('Latest request wins, unknown titles are excluded and offline play stays local', () async {
    final api = CatalogApi();
    final controller = AppController(api:api)..serverConnected=true..authToken='session';
    final old = controller.refreshPlayerCatalog();
    final current = controller.refreshPlayerCatalog();
    api.pending.last.complete(fixture);
    expect(await current, true);
    api.pending.first.complete({'games':[]});
    expect(await old, false);
    expect(controller.visibleGames.single.id,'hand');
    expect(controller.gameName('hand','ar'),'هاند الأبطال');
    expect(controller.gameName('hand','en'),'Champions Hand');
    expect(controller.ruleNote('hand','ar'),'قواعد خاصة');
    final failure = controller.refreshPlayerCatalog();
    api.pending.last.completeError(Exception('offline'));
    expect(await failure,false);
    expect(controller.visibleGames.single.id,'hand');
    controller.authToken='other';
    expect(controller.visibleGames.length,12);
    expect(controller.ruleNote('hand','ar'),isNull);
  });

  testWidgets('English player sees the saved title and notes in the rules sheet', (tester) async {
    final api = CatalogApi();
    final controller = AppController(api:api)..serverConnected=true..authToken='session'..localeCode='en';
    final update = controller.refreshPlayerCatalog();
    api.pending.single.complete(fixture);
    await update;
    await tester.pumpWidget(MaterialApp(home: Builder(builder:(context) => Scaffold(
      body: TextButton(onPressed:()=>showRules(context,'en','hand',controller:controller),child:const Text('Open'))))));
    await tester.tap(find.text('Open'));
    await tester.pumpAndSettle();
    expect(find.textContaining('Champions Hand'),findsOneWidget);
    expect(find.text('Tournament note'),findsOneWidget);
    expect(find.text('How to play'),findsOneWidget);
    expect(tester.takeException(), isNull);
  });
}
