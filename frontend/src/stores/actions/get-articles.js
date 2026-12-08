import callApi from "src/assets/call-api";
import { useStore } from "../store";
import { uniqBy } from "lodash";

export default async () => {
  const store = useStore();

  return callApi({ path: "/get-articles", method: "get" }).then((articles) => {
    // An article can be in several categories; it's listed under each one
    const categories = uniqBy(
      articles.flatMap(({ categories }) => categories),
      "id"
    ).sort((a, b) => a.order - b.order);

    store.media.articleCategories = categories;

    const articleList = {};
    categories.forEach((cat) => {
      articleList[cat.id] = articles.filter(({ categories }) =>
        categories.some(({ id }) => id == cat.id)
      );
    });

    store.media.articles = articleList;
  });
};
