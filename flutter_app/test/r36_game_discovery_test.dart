import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:warqna_mobile/main.dart';

void main() {
  test('R36 finds either language, Arabic marks and Basra aliases', () {
    final tarneeb = customerGamesR101.firstWhere((g) => g.id == 'tarneeb');
    final basra = customerGamesR101.firstWhere((g) => g.id == 'basra');
    final partner = customerGamesR101.firstWhere((g) => g.id == 'trix_partner');
    expect(matchesGameSearchR36(tarneeb, '  TARNEEB  '), isTrue);
    expect(matchesGameSearchR36(tarneeb, 'طَـرْنِيب'), isTrue);
    expect(matchesGameSearchR36(basra, 'بصرة'), isTrue);
    expect(matchesGameSearchR36(basra, 'basrah'), isTrue);
    expect(matchesGameSearchR36(partner, 'تركس شراكة'), isTrue);
    expect(matchesGameSearchR36(tarneeb, 'هاند'), isFalse);
    expect(matchesGameSearchR36(tarneeb, '', family: 'meld'), isFalse);
    expect(customerGamesR101.where((g) => matchesGameSearchR36(g, '', family: 'meld')), hasLength(4));
  });

  testWidgets('R36 game hall combines family and search and resets empty results', (tester) async {
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1;
    addTearDown(() { tester.view.resetPhysicalSize(); tester.view.resetDevicePixelRatio(); });
    final controller = AppController();
    addTearDown(controller.dispose);
    await tester.pumpWidget(MaterialApp(home: Directionality(
      textDirection: TextDirection.rtl,
      child: Scaffold(body: GamesPage(controller: controller)),
    )));
    expect(find.byKey(const ValueKey('r36-game-results')), findsOneWidget);
    await tester.tap(find.byKey(const ValueKey('r36-family-tarneeb')));
    await tester.pumpAndSettle();
    expect(find.text('النتائج: 3 / 12'), findsOneWidget);
    await tester.enterText(find.byKey(const ValueKey('r36-game-search')), 'هاند');
    await tester.pumpAndSettle();
    expect(find.byKey(const ValueKey('r36-games-empty')), findsOneWidget);
    await tester.tap(find.text('عرض جميع الألعاب'));
    await tester.pumpAndSettle();
    expect(find.text('النتائج: 12 / 12'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('Saved favorites lead the home grid and filter the library in both languages', (tester) async {
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    final controller = AppController();
    addTearDown(controller.dispose);
    controller.homeGameIds
      ..clear()
      ..addAll(['trix_partner', 'tarneeb']);
    await tester.pumpWidget(MaterialApp(home: Scaffold(body: SingleChildScrollView(
      child: R51FeaturedGamesAndTournaments(controller: controller, onTab: (_) {}),
    ))));
    final cards = tester.widgetList<R35ArtGameCard>(find.byType(R35ArtGameCard)).toList();
    expect(cards.take(2).map((card) => card.game.id), ['trix_partner', 'tarneeb']);
    expect(cards.where((card) => card.favorite), hasLength(2));

    for (final lang in ['ar', 'en']) {
      controller.localeCode = lang;
      await tester.pumpWidget(MaterialApp(home: Scaffold(body: GamesPage(
        key: ValueKey(lang), controller: controller,
      ))));
      await tester.tap(find.byKey(const ValueKey('library-favorites')));
      await tester.pumpAndSettle();
      expect(find.byKey(const ValueKey('r35-game-trix_partner')), findsOneWidget);
      expect(find.byKey(const ValueKey('r35-game-hand')), findsNothing);
      await tester.enterText(find.byKey(const ValueKey('r36-game-search')), 'طرنيب');
      await tester.pumpAndSettle();
      expect(find.byKey(const ValueKey('r35-game-tarneeb')), findsOneWidget);
      expect(find.byKey(const ValueKey('r35-game-trix_partner')), findsNothing);
      expect(tester.takeException(), isNull);
    }
  });
}
